<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'material_id', 'colour_id', 'supplier_id', 'quantity', 'unit_id', 'requested_date', 'received_date', 'recorded_by'])]
class MaterialSample extends Model
{
    use Auditable;

    protected $table = 'material_samples';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['requested_date' => 'date', 'received_date' => 'date'];
    }
}
