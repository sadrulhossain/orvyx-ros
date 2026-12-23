<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Licence;
use App\Support\PermissionCatalog;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionCatalogueController extends Controller
{
    /**
     * Permission catalogue
     *
     * Every permission per module with its label and the roles that hold it, and the list of roles. The superadmin
     * role is left out because it holds everything. The route is gated by `permissions.view`.
     */
    public function __invoke(): JsonResponse
    {
        $labels = PermissionCatalog::all();
        $superadmin = config('access.superadmin_role');

        $permissions = Permission::query()
            ->where('guard_name', PermissionCatalog::GUARD)
            ->with(['roles' => fn ($query) => $query->where('name', '!=', $superadmin)->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->filter(fn (Permission $permission) => Licence::allows($permission->name));

        return response()->json([
            'roles' => Role::query()->where('guard_name', PermissionCatalog::GUARD)->where('name', '!=', $superadmin)
                ->orderBy('name')->get()->map(fn (Role $role) => ['id' => $role->id, 'name' => $role->name]),
            'groups' => $permissions->groupBy(fn (Permission $permission) => explode('.', $permission->name)[0])->map(
                fn ($group) => $group->map(fn (Permission $permission) => [
                    'name' => $permission->name,
                    'label' => $labels[$permission->name] ?? null,
                    'roles' => $permission->roles->pluck('name')->values(),
                ])->values(),
            ),
        ]);
    }
}
