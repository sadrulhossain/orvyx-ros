<?php

namespace App\Enums;

/** Payment status keys. */
enum PaymentStatus: string
{
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
