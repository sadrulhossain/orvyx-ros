<?php

namespace App\Enums;

/** Status keys that every numbered document shares, for code that handles any of them. */
enum DocumentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
