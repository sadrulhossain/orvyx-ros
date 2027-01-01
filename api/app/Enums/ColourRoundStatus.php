<?php

namespace App\Enums;

enum ColourRoundStatus: string
{
    case Sent = 'sent';
    case Approved = 'approved';
    case Returned = 'returned';
}
