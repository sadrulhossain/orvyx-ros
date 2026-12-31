<?php

namespace App\Enums;

/** Reservation status keys. */
enum ReservationStatus: string
{
    case Active = 'active';
    case Released = 'released';
}
