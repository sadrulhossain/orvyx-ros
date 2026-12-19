<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasBomRules;
use App\Models\Concerns\IsBomLine;
use Illuminate\Database\Eloquent\Model;

/** An order's own copy of the bill of materials, so later style edits never change it. */
class OrderBomLine extends Model
{
    use Auditable;
    use HasBomRules;
    use IsBomLine;
}
