<?php

namespace App\Enums;

/** Whether an account can sign in. */
enum UserState: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
