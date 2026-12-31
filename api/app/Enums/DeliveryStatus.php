<?php

namespace App\Enums;

/** Goods check-in status keys. */
enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
