<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'buyer_id', 'description', 'active', 'garment_type', 'label_main', 'label_size', 'label_care', 'fabric_composition', 'fabric_quality', 'fabric_certification_id', 'preferred_supplier_id', 'buttons_front', 'buttons_cuff', 'pocket_count', 'wash_instruction'])]
class Style extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['active' => 'boolean', 'fabric_composition' => 'array', 'buttons_front' => 'integer', 'buttons_cuff' => 'integer', 'pocket_count' => 'integer'];
    }

    /** @return BelongsTo<Buyer, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    /** @return HasMany<StyleBomLine, $this> */
    public function bomLines(): HasMany
    {
        return $this->hasMany(StyleBomLine::class)->orderBy('id');
    }

    /** The operation breakdown of the style, by stage. */
    /** @return HasMany<OperationBreakdown, $this> */
    public function operations(): HasMany
    {
        return $this->hasMany(OperationBreakdown::class);
    }
}
