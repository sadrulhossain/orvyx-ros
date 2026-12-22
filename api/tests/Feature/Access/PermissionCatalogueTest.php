<?php

use Spatie\Permission\Models\Role;

it('needs permissions.view, not roles.view', function (): void {
    $this->getJson('/api/v1/permissions/catalogue')->assertUnauthorized();

    actingAsRole('roles-only', ['roles.view']);
    $this->getJson('/api/v1/permissions/catalogue')->assertForbidden();
});

it('lists each permission with its label and the roles that hold it, without the superadmin', function (): void {
    actingAsRole('auditor', ['permissions.view', 'users.view']);
    Role::findOrCreate(config('access.superadmin_role'), 'api')->givePermissionTo('users.view');

    $users = collect($this->getJson('/api/v1/permissions/catalogue')->assertOk()->json('groups.users'))->firstWhere('name', 'users.view');

    expect($users['label'])->not->toBeNull()->and($users['roles'])->toBe(['auditor']);
});
