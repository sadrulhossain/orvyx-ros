<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class DesignationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('designations.view');
    }

    /** The names fill the dropdown on the user form; one's own profile gets them with `GET /me`. */
    public function options(User $user): bool
    {
        return $user->checkPermissionTo('designations.view') || $user->checkPermissionTo('users.create') || $user->checkPermissionTo('users.update');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('designations.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('designations.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('designations.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('designations.delete');
    }
}
