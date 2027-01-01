<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Enums\SizeSampleStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'size_id', 'round', 'pieces', 'status', 'requested_date', 'sent_date', 'reference', 'decided_date', 'comments', 'recorded_by', 'decided_by'])]
class SizeSample extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    protected $table = 'size_samples';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['requested_date' => 'date', 'sent_date' => 'date', 'decided_date' => 'date', 'status' => SizeSampleStatus::class];
    }
}
