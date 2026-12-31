<?php

namespace App\Models;

use App\Enums\MachineStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['code', 'name', 'machine_type', 'line_id', 'tag_number', 'building_floor_id', 'status', 'active'])]
class Machine extends Model
{
    use Auditable;

    /** @var array<string, mixed> */
    protected $attributes = ['active' => true, 'status' => MachineStatus::Available->value];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'line_id' => 'integer',
            'building_floor_id' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<BuildingFloor, $this> */
    public function floor(): BelongsTo
    {
        return $this->belongsTo(BuildingFloor::class, 'building_floor_id');
    }

    /** @return BelongsTo<Line, $this> */
    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class, 'line_id');
    }
}
