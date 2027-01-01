<?php

namespace App\Support;

use App\Enums\DeliveryStatus;
use App\Enums\DocumentStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\RequisitionStatus;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Requisition and purchase order rules. */
final class Purchasing
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  bool  $fromOrder  start with what the order's plan requires
     */
    public static function createRequisition(array $attributes, bool $fromOrder = false): Requisition
    {
        return DB::transaction(function () use ($attributes, $fromOrder): Requisition {
            $requisition = new Requisition($attributes);
            $requisition->forceFill(['number' => Documents::number('REQ', 'requisition_numbers'), 'requested_by' => Station::actorId(), 'status' => RequisitionStatus::Draft->value])->save();

            if ($fromOrder) {
                $plan = Order::query()->findOrFail($requisition->order_id)->plan()->first();
                $totals = $plan === null ? [] : array_filter(Requirements::totals($plan), fn (array $t) => $t['required'] !== '0.0000');

                if ($totals === []) {
                    throw ValidationException::withMessages(['order_id' => 'This order requires no materials yet. Add its quantities and materials first.']);
                }

                foreach ($totals as $total) {
                    $requisition->lines()->create(['material_id' => $total['material_id'], 'quantity' => $total['required']]);
                }
            }

            return $requisition;
        });
    }

    /** @param  list<array<string, mixed>>  $lines */
    public static function setLines(Requisition|PurchaseOrder $document, array $lines): void
    {
        self::assertDraft($document);

        if ($document instanceof PurchaseOrder && ($blocked = Sampling::blocked($document->order, $lines)) !== []) {
            throw ValidationException::withMessages(collect($blocked)->mapWithKeys(fn (string $why, int $i) => ["lines.{$i}.material_id" => $why])->all());
        }

        DB::transaction(function () use ($document, $lines): void {
            $document->lines()->get()->each->delete();

            foreach ($lines as $line) {
                $document->lines()->create($line);
            }
        });
    }

    public static function assertDraft(Requisition|PurchaseOrder $document): void
    {
        if ($document->getAttribute('status') !== DocumentStatus::Draft->value) {
            throw ValidationException::withMessages(['status' => 'Only a draft can be changed.']);
        }
    }

    public static function moveRequisition(Requisition $requisition, string $to): void
    {
        if ($to === RequisitionStatus::Submitted->value && $requisition->lines()->doesntExist()) {
            throw ValidationException::withMessages(['status' => 'Add at least one line before submitting.']);
        }

        Documents::move($requisition, 'requisition', 'requisitions', $to, [RequisitionStatus::Submitted->value, RequisitionStatus::Approved->value, RequisitionStatus::Rejected->value, RequisitionStatus::Cancelled->value]);

        if ($to === RequisitionStatus::Submitted->value) {
            Documents::askApproval('requisitions', 'requisition.submitted', (string) $requisition->getAttribute('number'), "/requisitions/{$requisition->id}");
        }
    }

    /**
     * A purchase order started from a requisition copies its lines; the buyer then keeps what this supplier delivers
     * and enters the prices. One requisition can feed several purchase orders.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function createOrder(array $attributes): PurchaseOrder
    {
        return DB::transaction(function () use ($attributes): PurchaseOrder {
            $requisition = isset($attributes['requisition_id']) ? Requisition::query()->lockForUpdate()->findOrFail($attributes['requisition_id']) : null;

            if ($requisition !== null && ! in_array($requisition->getAttribute('status'), [RequisitionStatus::Approved->value, RequisitionStatus::Ordered->value], true)) {
                throw ValidationException::withMessages(['requisition_id' => 'The requisition is not approved.']);
            }

            $order = new PurchaseOrder($attributes);
            $order->forceFill([
                'number' => Documents::number('PO', 'purchase_order_numbers'),
                'status' => PurchaseOrderStatus::Draft->value,
                'order_id' => array_key_exists('order_id', $attributes) ? $attributes['order_id'] : $requisition?->order_id,
            ])->save();

            if ($requisition !== null) {
                foreach ($requisition->lines()->get() as $line) {
                    $order->lines()->create(['material_id' => $line->material_id, 'quantity' => $line->quantity, 'unit_price' => 0]);
                }

                $requisition->forceFill(['status' => RequisitionStatus::Ordered->value])->save();
            }

            return $order->refresh();
        });
    }

    public static function moveOrder(PurchaseOrder $order, string $to): void
    {
        if (in_array($to, [PurchaseOrderStatus::Submitted->value, PurchaseOrderStatus::Approved->value], true)) {
            Sampling::assertPurchasable($order);
        }

        if ($to === PurchaseOrderStatus::Submitted->value && $order->lines()->doesntExist()) {
            throw ValidationException::withMessages(['status' => 'Add at least one line before submitting.']);
        }

        if ($to === PurchaseOrderStatus::Cancelled->value && $order->deliveries()->where('status', '!=', DeliveryStatus::Rejected->value)->exists()) {
            throw ValidationException::withMessages(['status' => 'Goods were already checked in against this order. Close it instead.']);
        }

        Documents::move($order, 'purchase_order', 'purchase_orders', $to, [PurchaseOrderStatus::Draft->value, PurchaseOrderStatus::Submitted->value, PurchaseOrderStatus::Approved->value, PurchaseOrderStatus::Cancelled->value, PurchaseOrderStatus::Closed->value]);

        if ($to === PurchaseOrderStatus::Submitted->value) {
            Documents::askApproval('purchase_orders', 'purchase_order.submitted', (string) $order->getAttribute('number'), "/purchase-orders/{$order->id}");
        }
    }

    /**
     * Per line: what was ordered, received into stock, sent back from stock, waiting for check-in approval, and still due.
     * `room` is how much more may be checked in, including the over-delivery allowance.
     *
     * @return array<int, array{ordered: string, received: string, pending: string, outstanding: string, room: string, amount: int}>
     */
    public static function progress(PurchaseOrder $order): array
    {
        $deliveryApproved = DeliveryStatus::Approved->value;
        $deliveryPending = DeliveryStatus::Pending->value;
        $rows = DB::select(<<<SQL
            select p.id,
                   p.quantity as ordered,
                   (coalesce(d.received, 0) - coalesce(r.returned, 0))::numeric(20, 4) as received,
                   coalesce(d.pending, 0)::numeric(20, 4) as pending,
                   greatest(p.quantity - coalesce(d.received, 0) + coalesce(r.returned, 0), 0)::numeric(20, 4) as outstanding,
                   greatest(trunc(p.quantity * (100 + ?::numeric) / 100, 4) - coalesce(d.received, 0) + coalesce(r.returned, 0) - coalesce(d.pending, 0), 0)::numeric(20, 4) as room,
                   round(p.quantity * p.unit_price, -2)::bigint as amount
            from purchase_order_lines p
            left join lateral (
                select sum(dl.quantity) filter (where dv.status = '{$deliveryApproved}') as received,
                       sum(dl.quantity) filter (where dv.status = '{$deliveryPending}') as pending
                from delivery_lines dl join deliveries dv on dv.id = dl.delivery_id
                where dl.purchase_order_line_id = p.id
            ) d on true
            left join lateral (
                select sum(sr.quantity) as returned
                from supplier_returns sr
                join lots l on l.id = sr.lot_id
                join delivery_lines dl on dl.id = l.delivery_line_id
                where dl.purchase_order_line_id = p.id
            ) r on true
            where p.purchase_order_id = ?
            SQL, [(string) config('inventory.over_receipt_percent'), $order->id]);

        $progress = [];

        foreach ($rows as $row) {
            $progress[(int) $row->id] = [
                'ordered' => (string) $row->ordered,
                'received' => (string) $row->received,
                'pending' => (string) $row->pending,
                'outstanding' => (string) $row->outstanding,
                'room' => (string) $row->room,
                'amount' => (int) $row->amount,
            ];
        }

        return $progress;
    }

    /** Sets approved / partly received / received from what actually arrived. A closed order stays closed. */
    public static function refreshStatus(PurchaseOrder $order): void
    {
        if (! in_array($order->getAttribute('status'), [PurchaseOrderStatus::Approved->value, PurchaseOrderStatus::PartlyReceived->value, PurchaseOrderStatus::Received->value], true)) {
            return;
        }

        $progress = self::progress($order);
        $complete = array_filter($progress, fn (array $p) => $p['outstanding'] !== '0.0000') === [];
        $started = array_filter($progress, fn (array $p) => $p['received'] !== '0.0000') !== [];
        $status = $complete ? PurchaseOrderStatus::Received->value : ($started ? PurchaseOrderStatus::PartlyReceived->value : PurchaseOrderStatus::Approved->value);

        if ($status !== $order->getAttribute('status')) {
            $order->forceFill(['status' => $status])->save();
        }
    }
}
