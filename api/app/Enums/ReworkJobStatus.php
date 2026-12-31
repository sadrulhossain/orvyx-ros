<?php

namespace App\Enums;

/** Rework job status keys. */
enum ReworkJobStatus: string
{
    case Open = 'open';
    case Done = 'done';
}
