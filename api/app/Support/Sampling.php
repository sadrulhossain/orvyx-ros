<?php

namespace App\Support;

use App\Enums\ColourRoundStatus;
use App\Enums\DeliveryStatus;
use App\Enums\LcStatus;
use App\Enums\SizeSampleStatus;
use App\Enums\StockMovement;
use App\Models\Colour;
use App\Models\ColourRound;
use App\Models\Delivery;
use App\Models\LetterOfCredit;
use App\Models\Lot;
use App\Models\Material;
use App\Models\MaterialSample;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\SizeSample;
use App\Models\SizeSampleIssue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Goods procurement rules: which colours may be bought, sample rounds, fabric used by samples and LC deadlines. */
final class Sampling
{
    /**
     * The colours of each good on the order: the bill of materials line's own colour, or every colour of the order.
     *
     * @return array<int, list<int>> material id => colour ids
     */
    public static function goods(Order $order): array
    {
        $all = array_values($order->lines()->pluck('colour_id')->unique()->map(fn ($id) => (int) $id)->all());
        $goods = [];

        foreach ($order->bomLines()->get(['material_id', 'colour_id']) as $line) {
            $colours = $line->colour_id === null ? $all : [(int) $line->colour_id];
            $goods[(int) $line->material_id] = array_values(array_unique([...$goods[(int) $line->material_id] ?? [], ...$colours]));
        }

        return $goods;
    }

    /** @return list<string> "material|colour" pairs the buyer has approved */
    public static function approved(Order $order): array
    {
        return array_values(ColourRound::query()->where('order_id', $order->id)->where('status', ColourRoundStatus::Approved->value)->get()
            ->map(fn (ColourRound $r) => "{$r->getAttribute('material_id')}|{$r->getAttribute('colour_id')}")->all());
    }

    /**
     * Why lines of a purchase order may not be bought yet, by line position. Only goods on the bill of materials of
     * an order that requires colour approval are held; a line with no colour needs every colour of its good.
     *
     * @param  list<array<string, mixed>>  $lines  material_id and colour_id of each line
     * @return array<int, string>
     */
    public static function blocked(?Order $order, array $lines): array
    {
        if (! Licence::has('sampling') || $order === null || ! $order->getAttribute('colour_approval_required')) {
            return [];
        }

        $goods = self::goods($order);
        $approved = self::approved($order);
        $materials = Material::query()->whereIn('id', array_column($lines, 'material_id'))->pluck('name', 'id');
        $colours = Colour::query()->pluck('name', 'id');
        $blocked = [];

        foreach ($lines as $i => $line) {
            $material = (int) $line['material_id'];

            if (! isset($goods[$material])) {
                continue;
            }

            $wanted = isset($line['colour_id']) ? [(int) $line['colour_id']] : $goods[$material];
            $missing = array_filter($wanted, fn (int $colour) => ! in_array("{$material}|{$colour}", $approved, true));

            if ($wanted === []) {
                $blocked[$i] = "{$materials[$material]}: add the order's colours, then get the buyer's approval of each.";
            } elseif ($missing !== []) {
                $names = implode(', ', array_map(fn (int $c) => (string) ($colours[$c] ?? $c), $missing));
                $blocked[$i] = "{$materials[$material]}: the buyer has not approved {$names}.";
            }
        }

        return $blocked;
    }

    public static function assertPurchasable(PurchaseOrder $purchase): void
    {
        $blocked = self::blockedLines($purchase);

        if ($blocked !== []) {
            throw ValidationException::withMessages(['status' => implode(' ', array_unique($blocked))]);
        }
    }

    /** @return array<int, string> */
    public static function blockedLines(PurchaseOrder $purchase): array
    {
        return self::blocked($purchase->order, array_values($purchase->lines()->get()->map(fn ($l) => ['material_id' => $l->getAttribute('material_id'), 'colour_id' => $l->getAttribute('colour_id')])->all()));
    }

    /** The good and colour must be on the order. */
    public static function assertOnOrder(Order $order, int $material, ?int $colour = null): void
    {
        $goods = self::goods($order);

        if (! isset($goods[$material])) {
            throw ValidationException::withMessages(['material_id' => 'This material is not on the order\'s bill of materials.']);
        }

        if ($colour !== null && ! in_array($colour, $goods[$material], true)) {
            throw ValidationException::withMessages(['colour_id' => 'The order does not use this material in that colour.']);
        }
    }

    /** @param  array<string, mixed>  $data */
    public static function sendColour(Order $order, array $data): ColourRound
    {
        self::assertOnOrder($order, (int) $data['material_id'], (int) $data['colour_id']);

        return DB::transaction(function () use ($order, $data): ColourRound {
            Order::query()->lockForUpdate()->findOrFail($order->id);
            $last = ColourRound::query()->where(['order_id' => $order->id, 'material_id' => $data['material_id'], 'colour_id' => $data['colour_id']])->latest('id')->first();

            if ($last !== null && $last->getAttribute('status') !== ColourRoundStatus::Returned) {
                throw ValidationException::withMessages(['colour_id' => $last->getAttribute('status') === ColourRoundStatus::Approved ? 'This colour is already approved.' : 'The buyer has not answered the last piece yet.']);
            }

            return ColourRound::query()->create([...$data, 'order_id' => $order->id, 'status' => ColourRoundStatus::Sent, 'recorded_by' => Station::actorId()]);
        });
    }

    /** @param  array<string, mixed>  $data */
    public static function decideColour(ColourRound $round, array $data): void
    {
        if ($round->getAttribute('status') !== ColourRoundStatus::Sent) {
            throw ValidationException::withMessages(['status' => 'This round is already decided.']);
        }

        $sample = null;

        if ($data['status'] === ColourRoundStatus::Approved->value) {
            $sample = $data['material_sample_id'] ?? null;

            if ($sample === null && self::receivedSamples($round)->exists()) {
                throw ValidationException::withMessages(['material_sample_id' => 'Choose the sample the buyer approved.']);
            }
        }

        if ($sample !== null) {
            self::assertSample($round, (int) $sample);
        }

        $round->update([...$data, 'material_sample_id' => $sample, 'decided_by' => Station::actorId()]);
    }

    /** Mark, or correct, the sample the buyer chose on a colour already approved. */
    public static function chooseSample(ColourRound $round, int $sample): void
    {
        if ($round->getAttribute('status') !== ColourRoundStatus::Approved) {
            throw ValidationException::withMessages(['material_sample_id' => 'The buyer has not approved this round.']);
        }

        self::assertSample($round, $sample);
        $round->update(['material_sample_id' => $sample]);
    }

    /** @return Builder<MaterialSample> samples of the round's good and colour that have arrived */
    private static function receivedSamples(ColourRound $round): Builder
    {
        return MaterialSample::query()->where($round->only(['order_id', 'material_id', 'colour_id']))->whereNotNull('received_date');
    }

    private static function assertSample(ColourRound $round, int $sample): void
    {
        if (! self::receivedSamples($round)->whereKey($sample)->exists()) {
            throw ValidationException::withMessages(['material_sample_id' => 'Choose a received sample of this material and colour.']);
        }
    }

    public static function goodsReceived(Order $order): bool
    {
        return self::deliveries($order)->where('status', DeliveryStatus::Approved->value)->exists();
    }

    /**
     * Check-ins of the order: named on the check-in itself, or through its purchase order.
     *
     * @return Builder<Delivery>
     */
    public static function deliveries(Order $order): Builder
    {
        return Delivery::query()->where(fn (Builder $q) => $q->where('order_id', $order->id)
            ->orWhereIn('purchase_order_id', PurchaseOrder::query()->where('order_id', $order->id)->select('id')));
    }

    /** @param  array{size_id: int, pieces: int, requested_date: string}  $data */
    public static function requestSize(Order $order, array $data): SizeSample
    {
        if (! self::goodsReceived($order)) {
            throw ValidationException::withMessages(['size_id' => 'Size samples start once goods of this order are checked into the store.']);
        }

        if (! $order->lines()->where('size_id', $data['size_id'])->exists()) {
            throw ValidationException::withMessages(['size_id' => 'The order has no pieces of this size.']);
        }

        return DB::transaction(function () use ($order, $data): SizeSample {
            Order::query()->lockForUpdate()->findOrFail($order->id);
            $last = SizeSample::query()->where(['order_id' => $order->id, 'size_id' => $data['size_id']])->latest('round')->first();

            if ($last !== null && $last->getAttribute('status') !== SizeSampleStatus::Returned) {
                throw ValidationException::withMessages(['size_id' => 'The last sample of this size is still open or already approved.']);
            }

            return SizeSample::query()->create([...$data, 'order_id' => $order->id, 'round' => (int) $last?->getAttribute('round') + 1, 'status' => SizeSampleStatus::Requested, 'recorded_by' => Station::actorId()]);
        });
    }

    /** @param  array<string, mixed>  $data  status and what goes with it */
    public static function moveSize(SizeSample $sample, array $data): void
    {
        /** @var SizeSampleStatus $from */
        $from = $sample->getAttribute('status');
        $to = SizeSampleStatus::from((string) $data['status']);

        if (! in_array($to, $from->next(), true)) {
            throw ValidationException::withMessages(['status' => 'The sample cannot move to that step from here.']);
        }

        $values = ['status' => $to];

        if ($to === SizeSampleStatus::Sent) {
            $values += ['sent_date' => $data['date'], 'reference' => $data['reference']];
        } elseif (in_array($to, [SizeSampleStatus::Approved, SizeSampleStatus::Returned], true)) {
            $values += ['decided_date' => $data['date'], 'comments' => $data['comments'] ?? null, 'decided_by' => Station::actorId()];
        }

        $sample->update($values);
    }

    /** @param  array{lot_id: int, location_id: int, quantity: string, issued_date: string}  $data */
    public static function issueFabric(SizeSample $sample, array $data): SizeSampleIssue
    {
        return DB::transaction(function () use ($sample, $data): SizeSampleIssue {
            if (! in_array($sample->getAttribute('status'), [SizeSampleStatus::Requested, SizeSampleStatus::InMaking, SizeSampleStatus::Ready], true)) {
                throw ValidationException::withMessages(['quantity' => 'This sample has already left the floor.']);
            }

            $order = Order::query()->with('certifications')->findOrFail($sample->getAttribute('order_id'));
            $material = (int) Lot::query()->findOrFail($data['lot_id'])->material_id;
            // The material first (a reservation locks the same row), then the lot, as an ordinary issue does.
            Material::query()->whereKey($material)->lockForUpdate()->get('id');
            $lot = Lot::query()->lockForUpdate()->findOrFail($data['lot_id']);
            $lot->load(['material.category', 'deliveryLine.delivery']);
            self::assertOnOrder($order, $material);

            if ($lot->material?->category?->getAttribute('division') !== 'fabric') {
                throw ValidationException::withMessages(['lot_id' => 'Only fabric is issued to a sample.']);
            }

            if (($reason = Store::refusal($lot, $order, 'internal')) !== null) {
                throw ValidationException::withMessages(['lot_id' => $reason]);
            }

            if (! Stock::holds($lot, (int) $data['location_id'], (string) $data['quantity'])) {
                throw ValidationException::withMessages(['quantity' => "{$lot->number} does not hold that much at this location."]);
            }

            Reservations::assertIssuable($lot, $order->id, (string) $data['quantity'], 'quantity');

            $issue = SizeSampleIssue::query()->create([...$data, 'size_sample_id' => $sample->id, 'issued_by' => Station::actorId()]);
            Stock::post(StockMovement::SampleUse->value, $lot, (int) $data['location_id'], (string) $data['quantity'], $data['issued_date'], $issue, $order->id);
            Stock::warnIfLow($material, (string) $data['quantity']);

            return $issue;
        });
    }

    /** @param  array<string, mixed>  $data */
    public static function saveCredit(Order $order, array $data, ?LetterOfCredit $credit = null): LetterOfCredit
    {
        $values = [...($credit?->only(['status', 'imported', 'arrival_port', 'delivery_id', 'currency', 'exchange_rate']) ?? ['status' => LcStatus::Opened, 'imported' => false, 'currency' => 'BDT']), ...$data];
        $status = $values['status'] instanceof LcStatus ? $values['status'] : LcStatus::from((string) $values['status']);
        $steps = LcStatus::cases();
        $from = $credit?->getAttribute('status') ?? LcStatus::Opened;

        if (array_search($status, $steps, true) < array_search($from, $steps, true)) {
            throw ValidationException::withMessages(['status' => 'A letter of credit does not go back a step.']);
        }

        if ($status === LcStatus::ArrivedAtPort && ! $values['imported']) {
            throw ValidationException::withMessages(['status' => 'Only imported goods arrive at a port.']);
        }

        if (in_array($status, [LcStatus::ArrivedAtPort, LcStatus::Received], true) && $values['imported'] && blank($values['arrival_port'] ?? null)) {
            throw ValidationException::withMessages(['arrival_port' => 'Enter the port of arrival.']);
        }

        if (($values['delivery_id'] ?? null) !== null && ! self::deliveries($order)->whereKey($values['delivery_id'])->exists()) {
            throw ValidationException::withMessages(['delivery_id' => 'That check-in is not of this order.']);
        }

        if ($status === LcStatus::Received && ($values['delivery_id'] ?? null) === null) {
            throw ValidationException::withMessages(['delivery_id' => 'Choose the check-in that received these goods.']);
        }

        if (($values['currency'] ?? 'BDT') === 'BDT') {
            $values['exchange_rate'] = '1';
        }

        $values['status'] = $status;

        if ($credit === null) {
            return LetterOfCredit::query()->create([...$values, 'order_id' => $order->id, 'recorded_by' => Station::actorId()]);
        }

        $credit->update($values);

        return $credit;
    }

    /**
     * Letters of credit not shipped yet whose deadline is within the set number of days, or past.
     *
     * @return Collection<int, LetterOfCredit>
     */
    public static function dueCredits(): Collection
    {
        $until = now((string) config('inventory.timezone'))->addDays((int) Settings::get('lc_alert_days'))->toDateString();

        return LetterOfCredit::query()->where('status', LcStatus::Opened->value)->where('shipment_deadline', '<=', $until)->orderBy('shipment_deadline')->orderBy('id')->get();
    }
}
