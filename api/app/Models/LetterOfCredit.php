<?php

namespace App\Models;

use App\Enums\LcStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'number', 'bank', 'amount', 'currency', 'exchange_rate', 'shipment_deadline', 'status', 'imported', 'arrival_port', 'delivery_id', 'recorded_by'])]
class LetterOfCredit extends Model
{
    use Auditable;

    protected $table = 'letters_of_credit';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'exchange_rate' => 'decimal:6', 'shipment_deadline' => 'date', 'imported' => 'boolean', 'status' => LcStatus::class];
    }
}
