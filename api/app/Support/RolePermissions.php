<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Role;

/** Replaces the permissions of a role, without letting anyone change a permission they cannot grant. */
final class RolePermissions
{
    /** @param  list<string>  $names  permissions the actor may grant (see GrantablePermissions) */
    public static function replace(Role $role, array $names, User $actor): void
    {
        $before = self::snapshot($role);
        // What the actor cannot grant or cannot see (not held, or not licensed) stays as it is.
        $keep = $role->permissions->pluck('name')->reject(
            fn (string $name) => Licence::allows($name) && ($actor->isSuperadmin() || $actor->checkPermissionTo($name)),
        )->all();

        $role->syncPermissions([...$names, ...$keep]);
        $after = self::snapshot($role->load('permissions'));

        if ($before !== $after) {
            Audit::record('updated', $role, $before, $after);
        }
    }

    /** @return array{name: string, permissions: list<string>} */
    private static function snapshot(Role $role): array
    {
        return ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->sort()->values()->all()];
    }
}
