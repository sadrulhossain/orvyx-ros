<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The order rules, in one place. */
final class Orders
{
    public static function assertOpen(Order $order): void
    {
        if ($order->isLocked()) {
            throw ValidationException::withMessages(['status' => "A {$order->status} order cannot be changed."]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $certifications
     */
    public static function create(array $attributes, array $certifications): Order
    {
        return DB::transaction(function () use ($attributes, $certifications): Order {
            $order = Order::query()->create($attributes)->refresh();
            self::syncCertifications($order, $certifications);
            self::copyBom($order);

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>|null  $certifications  null = leave as they are
     */
    public static function update(Order $order, array $attributes, ?array $certifications): void
    {
        DB::transaction(function () use ($order, $attributes, $certifications): void {
            $order->update($attributes);

            if ($certifications !== null) {
                self::syncCertifications($order, $certifications);
            }

            if ($order->wasChanged('style_id')) {
                self::copyBom($order);
            }
        });
    }

    /** The order takes its own copy of the style's bill of materials. */
    public static function copyBom(Order $order): void
    {
        $lines = $order->style()->sole()->bomLines()->get()
            ->map(fn ($line) => $line->only(['material_id', 'colour_id', 'size_id', 'basis', 'consumption', 'wastage_percent', 'rounding', 'by_colour_set', 'notes']))
            ->all();

        Bom::sync($order->bomLines(), array_values($lines));
    }

    /** Quantities and materials are fixed once the order is planned. */
    public static function assertEditable(Order $order): void
    {
        self::assertOpen($order);

        if (! $order->isEditable()) {
            throw ValidationException::withMessages(['order' => 'Remove the order plan first: quantities and materials are fixed once planned.']);
        }
    }

    /** @param  list<array{colour_id: int, size_id: int, quantity: int}>  $lines */
    public static function syncLines(Order $order, array $lines): void
    {
        $wanted = [];

        foreach ($lines as $line) {
            $key = "{$line['colour_id']}-{$line['size_id']}";

            if (isset($wanted[$key])) {
                throw ValidationException::withMessages(['lines' => 'A colour and size appears twice.']);
            }

            $wanted[$key] = $line;
        }

        if ($wanted === [] && $order->status !== OrderStatus::Draft->value) {
            throw ValidationException::withMessages(['lines' => 'A confirmed order needs at least one quantity.']);
        }

        DB::transaction(function () use ($order, $wanted): void {
            $existing = $order->lines()->get()->keyBy(fn ($row) => "{$row->colour_id}-{$row->size_id}");
            $existing->diffKeys($wanted)->each->delete();

            foreach ($wanted as $key => $line) {
                $row = $existing->get($key);
                $row ? $row->update($line) : $order->lines()->create($line);
            }
        });
    }

    public static function setStatus(Order $order, string $status): void
    {
        if ($status === OrderStatus::Confirmed->value && ($order->lines()->doesntExist() || $order->bomLines()->doesntExist())) {
            throw ValidationException::withMessages(['status' => 'Enter the quantities and the bill of materials before confirming.']);
        }

        if ($status === OrderStatus::Cancelled->value && $order->packingLists()->whereHas('delivery')->exists()) {
            throw ValidationException::withMessages(['status' => 'Goods of this order have left the factory, so it cannot be cancelled.']);
        }

        DB::transaction(function () use ($order, $status): void {
            $order->forceFill(['status' => $status])->save();

            // What the order did not use goes back to every other order.
            if (in_array($status, [OrderStatus::Closed->value, OrderStatus::Cancelled->value], true)) {
                Reservations::releaseFor($order);
            }
        });
    }

    /** @param  list<int>  $ids */
    private static function syncCertifications(Order $order, array $ids): void
    {
        $ids = array_map(intval(...), $ids);
        sort($ids);
        $old = $order->certifications()->pluck('certifications.id')->sort()->values()->all();

        if ($old === $ids) {
            return;
        }

        $order->certifications()->sync($ids);
        Audit::record('certifications_changed', $order, ['certification_ids' => $old], ['certification_ids' => $ids]);
    }
}
