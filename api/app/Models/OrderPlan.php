<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $material_need_by
 * @property Carbon|null $cutting_start
 * @property Carbon|null $sewing_start
 * @property Carbon|null $finishing_start
 */
#[Fillable(['order_id', 'batch_size', 'material_need_by', 'cutting_start', 'sewing_start', 'finishing_start'])]
class OrderPlan extends Model
{
    use Auditable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['batch_size' => 'integer', 'material_need_by' => 'date', 'cutting_start' => 'date', 'sewing_start' => 'date', 'finishing_start' => 'date'];
    }

    /** @return HasMany<PlanMaterial, $this> */
    public function materials(): HasMany
    {
        return $this->hasMany(PlanMaterial::class)->orderBy('material_id');
    }
}
