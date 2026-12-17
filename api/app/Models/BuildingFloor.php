<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['building_id', 'code', 'name', 'active'])]
class BuildingFloor extends Model
{
    use Auditable;

    /** @var array<string, mixed> */
    protected $attributes = ['active' => true];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['building_id' => 'integer', 'active' => 'boolean'];
    }

    /** @return BelongsTo<Building, $this> */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }
}
