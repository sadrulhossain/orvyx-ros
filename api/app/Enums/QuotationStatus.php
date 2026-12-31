<?php

namespace App\Enums;

/** Quotation status keys. */
enum QuotationStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
}
