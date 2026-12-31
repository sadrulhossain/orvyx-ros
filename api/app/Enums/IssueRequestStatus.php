<?php

namespace App\Enums;

/** Issue request status keys. */
enum IssueRequestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Issued = 'issued';
    case Cancelled = 'cancelled';
}
