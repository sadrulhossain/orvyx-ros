<?php

namespace App\Enums;

/** Stock adjustment status keys. */
enum AdjustmentStatus: string
{
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
