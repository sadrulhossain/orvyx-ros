<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'material_id', 'supplier_id', 'price', 'currency', 'exchange_rate', 'lead_time_days', 'note', 'recorded_by'])]
class SupplierOffer extends Model
{
    use Auditable;

    protected $table = 'supplier_offers';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price' => 'integer', 'exchange_rate' => 'decimal:6', 'lead_time_days' => 'integer'];
    }
}
