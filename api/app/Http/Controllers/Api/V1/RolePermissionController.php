<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateRolePermissionsRequest;
use App\Http\Resources\Api\V1\RoleResource;
use App\Support\RolePermissions;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    /**
     * Set a role's permissions
     *
     * Access control from the Permissions menu, gated by `permissions.update`. A permission you do not hold
     * is rejected (422), and one the role already has that you do not hold is kept. Never the superadmin role.
     */
    public function __invoke(UpdateRolePermissionsRequest $request, Role $role): RoleResource
    {
        RolePermissions::replace($role, $request->validated('permissions'), $request->user());

        return new RoleResource($role->load('permissions')->loadCount('users'));
    }
}
