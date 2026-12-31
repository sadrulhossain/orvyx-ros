<?php

namespace App\Enums;

/** What was done with a defective piece; labels are in config/production.php. */
enum DefectAction: string
{
    case Repaired = 'repaired';
    case Rework = 'rework';
    case Rejected = 'rejected';
}
