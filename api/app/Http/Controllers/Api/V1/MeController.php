<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\User;
use App\Services\MediaService;
use App\Support\Licence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class MeController extends Controller
{
    /**
     * Current user
     *
     * The authenticated user with role and permission names. The superadmin
     * gets every permission name.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $permissions = $user->isSuperadmin()
            ? Permission::query()->where('guard_name', 'api')->orderBy('name')->pluck('name')
            : $user->getAllPermissions()->pluck('name')->sort()->values();

        $permissions = $permissions->filter(Licence::allows(...))->values();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_superadmin' => $user->isSuperadmin(),
                'is_station' => (bool) $user->is_station,
                'phone' => $user->phone,
                'employee_code' => $user->employee_code,
                'designation_id' => $user->designation_id,
                'designation' => $user->designation?->name,
                'department_id' => $user->department_id,
                'department' => $user->department?->name,
                'address' => $user->address,
                // Choices for one's own profile: the active entries, and the one already chosen.
                'department_options' => $this->choices(Department::class, $user->department_id),
                'designation_options' => $this->choices(Designation::class, $user->designation_id),
                'image' => app(MediaService::class)->describe($user->image),
                'roles' => $user->getRoleNames()->sort()->values(),
                'permissions' => $permissions,
            ],
        ]);
    }

    /**
     * @param  class-string<Department|Designation>  $model
     * @return list<array{id: int, name: string}>
     */
    private function choices(string $model, ?int $current): array
    {
        return array_values($model::query()->where('active', true)->orWhere('id', $current)->orderBy('name')->get()
            ->map(fn (Department|Designation $row) => ['id' => (int) $row->id, 'name' => (string) $row->getAttribute('name')])->all());
    }
}
