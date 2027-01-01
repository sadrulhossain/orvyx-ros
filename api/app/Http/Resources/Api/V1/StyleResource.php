<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Style;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Style */
class StyleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'buyer_id' => $this->buyer_id,
            'buyer' => $this->buyer?->name,
            'description' => $this->description,
            'active' => $this->active,
            'garment_type' => $this->garment_type,
            'label_main' => $this->label_main,
            'label_size' => $this->label_size,
            'label_care' => $this->label_care,
            'fabric_composition' => $this->fabric_composition ?? [],
            'fabric_quality' => $this->fabric_quality,
            'fabric_certification_id' => $this->fabric_certification_id,
            'preferred_supplier_id' => $this->preferred_supplier_id,
            'buttons_front' => $this->buttons_front,
            'buttons_cuff' => $this->buttons_cuff,
            'pocket_count' => $this->pocket_count,
            'wash_instruction' => $this->wash_instruction,
            'bom_lines_count' => $this->whenCounted('bomLines'),
            'bom_lines' => BomLineResource::collection($this->whenLoaded('bomLines')),
        ];
    }
}
