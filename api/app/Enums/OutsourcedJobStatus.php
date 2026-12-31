<?php

namespace App\Enums;

/** Outsourced job status keys. */
enum OutsourcedJobStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case PartlyReceived = 'partly_received';
    case Received = 'received';
}
