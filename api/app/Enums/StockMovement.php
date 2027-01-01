<?php

namespace App\Enums;

/** Ledger movement types; label and sign are in config/inventory.php. */
enum StockMovement: string
{
    case Opening = 'opening';
    case Receipt = 'receipt';
    case Issue = 'issue';
    case Return = 'return';
    case SupplierReturn = 'supplier_return';
    case Transfer = 'transfer';
    case Adjustment = 'adjustment';
    case Damage = 'damage';
    case SampleUse = 'sample_use';
}
