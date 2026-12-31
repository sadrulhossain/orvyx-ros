<?php

namespace App\Enums;

/** Machine status keys; labels are in config/production.php. */
enum MachineStatus: string
{
    case Available = 'available';
    case Maintenance = 'maintenance';
    case Retired = 'retired';
}
