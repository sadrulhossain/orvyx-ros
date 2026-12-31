<?php

namespace App\Support;

use App\Enums\MachineStatus;
use App\Enums\OrderStatus;
use App\Models\Machine;
use App\Models\MachineAssignment;
use App\Models\Order;
use App\Models\OrderLineLayoutMachine;
use App\Models\OrderLineSetup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The floor layout of an order on a line: actual machines at numbered positions. It starts as a copy of the line's own
 * machines and changes without touching them. A machine is never in two places on the same days.
 */
class FloorLayout
{
    /** Orders whose lines are or will be in use. */
    public const OPEN = OrderStatus::OPEN;

    public function capacity(OrderLineSetup $setup): int
    {
        return $setup->line->machine_capacity ?? (int) Settings::get('machines_per_line');
    }

    /** Replaces the layout with the line's machines that are free on the setup's days, in code order. */
    public function copy(OrderLineSetup $setup): void
    {
        DB::transaction(function () use ($setup): void {
            $this->lockOpen($setup);

            $ids = $this->usable($setup)->where('line_id', $setup->line_id)->orderBy('code')->lockForUpdate()
                ->limit($this->capacity($setup))->pluck('id');

            $this->replace($setup, $ids->values()->map(fn ($id, int $i) => ['position' => $i + 1, 'machine_id' => (int) $id])->all());
        });
    }

    /** @param  list<array{position: int|string, machine_id: int|string}>  $rows */
    public function save(OrderLineSetup $setup, array $rows): void
    {
        DB::transaction(function () use ($setup, $rows): void {
            $this->lockOpen($setup);
            $capacity = $this->capacity($setup);
            // Locked in id order, so two layouts saved at once cannot take the same machine.
            $machines = Machine::query()->whereKey(array_column($rows, 'machine_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $kept = $setup->layout()->pluck('machine_id')->all();
            [$start, $end] = [$setup->start_date->format('Y-m-d'), $setup->end_date->format('Y-m-d')];
            $clean = [];

            foreach ($rows as $i => $row) {
                $position = (int) $row['position'];
                $machine = $machines->get((int) $row['machine_id']) ?? $this->refuse("stations.{$i}.machine_id", 'This machine does not exist.');

                if ($position > $capacity) {
                    $this->refuse("stations.{$i}.position", "{$setup->line->code} has positions 1 to {$capacity}.");
                }

                // A machine already in the layout may stay while it is out for repair.
                if ((! $machine->active || $machine->status !== MachineStatus::Available->value) && ! in_array($machine->id, $kept, true)) {
                    $this->refuse("stations.{$i}.machine_id", "{$machine->code} is not available.");
                }

                if (($clash = $this->clash($machine, $setup, $start, $end)) !== null) {
                    $this->refuse("stations.{$i}.machine_id", $clash);
                }

                $clean[] = ['position' => $position, 'machine_id' => $machine->id];
            }

            $this->replace($setup, $clean);
        });
    }

    /** Refuses new dates for a setup on which one of its machines is already somewhere else. */
    public function assertDatesFit(OrderLineSetup $setup, string $start, string $end): void
    {
        foreach (Machine::query()->whereIn('id', $setup->layout()->select('machine_id'))->orderBy('id')->lockForUpdate()->get() as $machine) {
            if (($clash = $this->clash($machine, $setup, $start, $end)) !== null) {
                $this->refuse('end_date', $clash);
            }
        }
    }

    /** Why the machine is taken by another order's (or line's) layout or assignment on those days, or null. */
    private function clash(Machine $machine, OrderLineSetup $setup, string $start, string $end): ?string
    {
        $layout = $this->layouts($start, $end)->where('machine_id', $machine->id)->where('order_line_setup_id', '!=', $setup->id)
            ->with('setup.order', 'setup.line')->first();

        if ($layout !== null) {
            $other = $layout->setup;

            return "{$machine->code} is already on order {$other->order->number}, {$other->line->code}, from {$other->start_date->format('Y-m-d')} to {$other->end_date->format('Y-m-d')}.";
        }

        $assigned = $this->assignments($setup, $start, $end)->where('machine_id', $machine->id)->with('plan.order')->first();

        return $assigned === null ? null
            : "{$machine->code} is already on order {$assigned->plan->order->number} from {$assigned->start_date->format('Y-m-d')} to {$assigned->end_date->format('Y-m-d')}.";
    }

    /**
     * Layout places of open orders whose setups share a day with the range.
     *
     * @return Builder<OrderLineLayoutMachine>
     */
    public function layouts(string $start, string $end): Builder
    {
        return OrderLineLayoutMachine::query()->whereHas('setup', fn (Builder $q) => $q->where('start_date', '<=', $end)->where('end_date', '>=', $start)
            ->whereHas('order', fn (Builder $o) => $o->whereIn('status', self::OPEN)));
    }

    /**
     * Machine assignments on the same days, other than this order's own on this line.
     *
     * @return Builder<MachineAssignment>
     */
    private function assignments(OrderLineSetup $setup, string $start, string $end): Builder
    {
        return MachineAssignment::query()->where('start_date', '<=', $end)->where('end_date', '>=', $start)
            ->whereHas('plan', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('order_id', '!=', $setup->order_id)->orWhere('line_id', '!=', $setup->line_id))
                ->whereHas('order', fn (Builder $o) => $o->whereIn('status', OrderStatus::RUNNING)));
    }

    /**
     * Machines that can be put into this layout: available, and nowhere else on the setup's days.
     *
     * @return Builder<Machine>
     */
    public function usable(OrderLineSetup $setup): Builder
    {
        [$start, $end] = [$setup->start_date->format('Y-m-d'), $setup->end_date->format('Y-m-d')];

        return Machine::query()->where('active', true)->where('status', MachineStatus::Available->value)
            ->whereNotIn('id', $this->layouts($start, $end)->where('order_line_setup_id', '!=', $setup->id)->select('machine_id'))
            ->whereNotIn('id', $this->assignments($setup, $start, $end)->select('machine_id'));
    }

    /**
     * @return Collection<int, array{position: int, machine_id: int, code: string, tag_number: string|null, machine_type: string|null}>
     */
    public function stations(OrderLineSetup $setup): Collection
    {
        return $setup->layout()->with('machine')->get()->map(fn (OrderLineLayoutMachine $s) => [
            'position' => $s->position, 'machine_id' => $s->machine_id, 'code' => $s->machine->code,
            'tag_number' => $s->machine->tag_number, 'machine_type' => $s->machine->machine_type,
        ])->toBase();
    }

    /** @param  list<array{position: int, machine_id: int}>  $rows */
    private function replace(OrderLineSetup $setup, array $rows): void
    {
        $setup->layout()->get()->each->delete();

        foreach ($rows as $row) {
            $setup->layout()->create($row);
        }
    }

    private function lockOpen(OrderLineSetup $setup): void
    {
        $order = Order::query()->lockForUpdate()->findOrFail($setup->order_id);

        if (! in_array($order->status, self::OPEN, true)) {
            $this->refuse('order', 'The layout of a confirmed, planned or running order can be changed.');
        }
    }

    private function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
