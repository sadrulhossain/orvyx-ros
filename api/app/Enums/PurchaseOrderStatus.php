<?php

namespace App\Enums;

/** Purchase order status keys. */
enum PurchaseOrderStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case PartlyReceived = 'partly_received';
    case Received = 'received';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
}
