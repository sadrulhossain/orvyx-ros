<?php

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function targetRole(array $permissions): Role
{
    foreach ($permissions as $name) {
        Permission::findOrCreate($name, 'api');
    }

    return Role::findOrCreate('target', 'api')->syncPermissions($permissions);
}

it('needs permissions.update', function (): void {
    $role = targetRole([]);
    $url = "/api/v1/permissions/roles/{$role->id}";

    $this->putJson($url, ['permissions' => []])->assertUnauthorized();

    actingAsRole('reader', ['permissions.view', 'roles.update']);
    $this->putJson($url, ['permissions' => []])->assertForbidden();
});

it('replaces what the actor can grant and keeps what they cannot', function (): void {
    $role = targetRole(['users.view', 'users.delete']);
    actingAsRole('access', ['permissions.update', 'users.view', 'users.update']);

    $this->putJson("/api/v1/permissions/roles/{$role->id}", ['permissions' => ['users.update']])->assertOk();

    expect($role->refresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['users.delete', 'users.update']);
});

it('rejects a permission the actor does not hold and a missing list', function (): void {
    $role = targetRole(['users.delete']);
    actingAsRole('access', ['permissions.update']);

    $this->putJson("/api/v1/permissions/roles/{$role->id}", ['permissions' => ['users.delete']])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['permissions.0']]]);
    $this->putJson("/api/v1/permissions/roles/{$role->id}", [])->assertUnprocessable();
});

it('never changes the superadmin role', function (): void {
    $superadmin = Role::findOrCreate(config('access.superadmin_role'), 'api');
    actingAsRole('access', ['permissions.update']);

    $this->putJson("/api/v1/permissions/roles/{$superadmin->id}", ['permissions' => []])->assertForbidden();
});
