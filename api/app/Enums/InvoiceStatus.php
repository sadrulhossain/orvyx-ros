<?php

namespace App\Enums;

/** Calculated from a payment total, never stored. */
enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case PartlyPaid = 'partly_paid';
    case Paid = 'paid';
}
