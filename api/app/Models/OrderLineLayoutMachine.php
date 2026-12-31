<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_line_setup_id', 'position', 'machine_id'])]
class OrderLineLayoutMachine extends Model
{
    use Auditable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['order_line_setup_id' => 'integer', 'position' => 'integer', 'machine_id' => 'integer'];
    }

    /** @return BelongsTo<OrderLineSetup, $this> */
    public function setup(): BelongsTo
    {
        return $this->belongsTo(OrderLineSetup::class, 'order_line_setup_id');
    }

    /** @return BelongsTo<Machine, $this> */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }
}
