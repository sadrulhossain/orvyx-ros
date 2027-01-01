<?php

namespace App\Enums;

/** A letter of credit only moves forward; goods from inside the country skip the port. */
enum LcStatus: string
{
    case Opened = 'opened';
    case Shipped = 'shipped';
    case ArrivedAtPort = 'arrived_at_port';
    case Received = 'received';
}
