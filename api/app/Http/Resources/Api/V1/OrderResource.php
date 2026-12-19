<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Order;
use App\Models\OrderLine;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'buyer_id' => $this->buyer_id,
            'buyer' => $this->buyer?->name,
            'style_id' => $this->style_id,
            'style' => $this->style?->code,
            'buyer_po' => $this->buyer_po,
            'order_date' => $this->order_date->toDateString(),
            'delivery_date' => $this->delivery_date?->toDateString(),
            'currency' => $this->currency,
            'exchange_rate' => $this->exchange_rate,
            // Agreed on the quotation and fixed: no request changes them. The price only for those who see quotations.
            'unit_price' => $this->unit_price !== null && $request->user()?->can('quotations.view') ? Money::toAmount($this->unit_price) : null,
            'production_days' => $this->production_days,
            'is_abnormal' => $this->is_abnormal,
            'quantity' => (int) ($this->lines_sum_quantity ?? ($this->relationLoaded('lines') ? $this->lines->sum('quantity') : 0)),
            'size_ratio' => (object) ($this->size_ratio ?? []),
            'approval_date' => $this->approval_date?->toDateString(),
            'approval_reference' => $this->approval_reference,
            'approved_by' => $this->approved_by,
            'editable' => $this->isEditable(),
            'status' => $this->status,
            'next_statuses' => $this->nextStatuses(),
            'notes' => $this->notes,
            'total_quantity' => (int) ($this->lines_sum_quantity ?? ($this->relationLoaded('lines') ? $this->lines->sum('quantity') : 0)),
            'certification_ids' => $this->whenLoaded('certifications', fn () => $this->certifications->pluck('id')->all()),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (OrderLine $line) => [
                'colour_id' => $line->colour_id,
                'size_id' => $line->size_id,
                'quantity' => $line->quantity,
            ])->all()),
            'bom_lines' => BomLineResource::collection($this->whenLoaded('bomLines')),
            'packing_rule' => $this->whenLoaded('packingRule', fn () => $this->packingRule === null ? null : [
                'method' => $this->packingRule->method,
                'pieces_per_carton' => $this->packingRule->pieces_per_carton,
                'size_ratio' => $this->packingRule->size_ratio ?? [],
                'instructions' => $this->packingRule->instructions,
            ]),
        ];
    }
}
