<?php

namespace App\Enums;

/** Stock count status keys. */
enum StockCountStatus: string
{
    case Open = 'open';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
