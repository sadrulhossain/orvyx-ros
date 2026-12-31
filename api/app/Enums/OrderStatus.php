<?php

namespace App\Enums;

/** Order status keys; the flow is in config/statuses.php. */
enum OrderStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Planned = 'planned';
    case InProduction = 'in_production';
    case Packed = 'packed';
    case Delivered = 'delivered';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    /** Orders whose lines are or will be in use. */
    public const OPEN = [self::Confirmed->value, self::Planned->value, self::InProduction->value];

    /** Planned orders, on the floor or about to be. */
    public const RUNNING = [self::Planned->value, self::InProduction->value];
}
