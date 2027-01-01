<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Enums\ColourRoundStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'material_id', 'colour_id', 'material_sample_id', 'sent_date', 'reference', 'status', 'decided_date', 'comments', 'recorded_by', 'decided_by'])]
class ColourRound extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    protected $table = 'colour_rounds';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sent_date' => 'date', 'decided_date' => 'date', 'status' => ColourRoundStatus::class];
    }
}
