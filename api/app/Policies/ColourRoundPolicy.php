<?php

namespace App\Policies;

use App\Models\ColourRound;
use App\Models\User;

/** Buyer comment files: read with sampling.view, added and removed with sampling.decide. */
class ColourRoundPolicy
{
    public function view(User $user, ColourRound $record): bool
    {
        return $user->checkPermissionTo('sampling.view');
    }

    public function update(User $user, ColourRound $record): bool
    {
        return $user->checkPermissionTo('sampling.decide');
    }
}
