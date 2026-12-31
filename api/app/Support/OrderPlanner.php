<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The order plan: material requirements with wastage, and the batches the pieces travel in. */
final class OrderPlanner
{
    public function __construct(private readonly ProcessTemplates $templates, private readonly Requirements $requirements) {}

    /**
     * Creates or rebuilds the plan and marks the order planned.
     *
     * @param  array<string, mixed>  $data  batch size and key dates
     */
    public function plan(Order $order, array $data): OrderPlan
    {
        return DB::transaction(function () use ($order, $data): OrderPlan {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($order->status, [OrderStatus::Confirmed->value, OrderStatus::Planned->value], true)) {
                throw ValidationException::withMessages(['order' => 'Only a confirmed or planned order can be planned.']);
            }

            if ($order->batches()->whereNotNull('shade_lot')->exists()) {
                throw ValidationException::withMessages(['order' => 'Some batches already have a shade lot. Clear those before planning again.']);
            }

            $size = (int) ($data['batch_size'] ?? config('orders.batch_size'));
            $requirements = $this->requirements->forOrder($order, $size);

            if ($requirements === []) {
                throw ValidationException::withMessages(['order' => 'The bill of materials does not cover any ordered colour and size.']);
            }

            $plan = OrderPlan::query()->firstOrNew(['order_id' => $order->id]);
            $plan->fill([...$data, 'batch_size' => $size])->save();

            SyncLines::sync($plan->materials(), $requirements, ['material_id']);
            $this->batches($order, $size);
            // The floor works through its own copy of the garment's stages.
            $this->templates->copyTo($order);
            $order->forceFill(['status' => OrderStatus::Planned->value])->save();

            return $plan;
        });
    }

    /** Removes the plan so quantities can change again. */
    public function unplan(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::Planned->value) {
                throw ValidationException::withMessages(['order' => 'Only a planned order can be unplanned.']);
            }

            // A planned order has no cut lays: the first cut puts it in production.
            $order->lays->each->delete();
            $order->allocations->each->delete();
            $order->stages->each->delete();
            $order->batches()->delete();
            $order->plan()->first()?->delete();
            $order->forceFill(['status' => OrderStatus::Confirmed->value])->save();
        });
    }

    /**
     * A batch is a pack of one colour. Each colour is cut into batches of `$size`; the last one of a colour holds
     * the remainder.
     */
    private function batches(Order $order, int $size): void
    {
        $colours = DB::table('order_lines')->where('order_id', $order->id)->groupBy('colour_id')->orderBy('colour_id')
            ->selectRaw('colour_id, sum(quantity) as quantity')->get();
        $count = (int) $colours->sum(fn ($c) => (int) ceil($c->quantity / $size));

        if ($count > (int) config('orders.max_batches')) {
            throw ValidationException::withMessages(['batch_size' => "This would make {$count} batches. Use a larger batch size."]);
        }

        $rows = [];
        $number = 0;
        $now = now();

        foreach ($colours as $colour) {
            for ($left = (int) $colour->quantity; $left > 0; $left -= $size) {
                $rows[] = [
                    'order_id' => $order->id, 'number' => ++$number, 'colour_id' => $colour->colour_id, 'size_id' => null,
                    'quantity' => min($left, $size), 'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }

        $order->batches()->delete();

        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table('batches')->insert($chunk);
        }

        // Bulk writes skip model events, so the audit entry is written here.
        Audit::record('batches_generated', $order, [], ['batches' => $number, 'batch_size' => $size]);
    }
}
