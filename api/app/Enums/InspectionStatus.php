<?php

namespace App\Enums;

/** Final inspection status keys. */
enum InspectionStatus: string
{
    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';
}
