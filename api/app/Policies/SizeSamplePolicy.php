<?php

namespace App\Policies;

use App\Models\SizeSample;
use App\Models\User;

/** Buyer comment files: read with sampling.view, added and removed with sampling.decide. */
class SizeSamplePolicy
{
    public function view(User $user, SizeSample $record): bool
    {
        return $user->checkPermissionTo('sampling.view');
    }

    public function update(User $user, SizeSample $record): bool
    {
        return $user->checkPermissionTo('sampling.decide');
    }
}
