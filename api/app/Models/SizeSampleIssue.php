<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['size_sample_id', 'lot_id', 'location_id', 'quantity', 'issued_date', 'issued_by'])]
class SizeSampleIssue extends Model
{
    use Auditable;

    protected $table = 'size_sample_issues';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['issued_date' => 'date'];
    }
}
