<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDepartmentRequest;
use App\Http\Requests\Api\V1\UpdateDepartmentRequest;
use App\Http\Resources\Api\V1\DepartmentResource;
use App\Models\Department;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DepartmentController extends Controller
{
    /** List Departments */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Department::class);

        $query = ListQuery::apply(
            Department::query(),
            $request,
            search: ['name'],
            sortable: ['name', 'id'],
            filters: ['active' => fn (Builder $q, string $value) => $q->where('active', $value === 'yes')],
            default: 'name',
        );

        return DepartmentResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All departments as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('options', Department::class);
        $rows = Department::query()->orderBy('name')->get();

        return response()->json(['data' => $rows->map(fn (Department $m) => ['id' => $m->id, 'label' => $m->name.($m->active ? '' : ' (inactive)')])->values()]);
    }

    /** Show a department */
    public function show(Department $department): DepartmentResource
    {
        Gate::authorize('view', $department);

        return new DepartmentResource($department);
    }

    /** Create a department */
    public function store(StoreDepartmentRequest $request): DepartmentResource
    {
        return new DepartmentResource(Department::query()->create($request->validated())->refresh());
    }

    /** Update a department */
    public function update(UpdateDepartmentRequest $request, Department $department): DepartmentResource
    {
        $department->update($request->validated());

        return new DepartmentResource($department);
    }

    /** Delete a department */
    public function destroy(Department $department): Response
    {
        Gate::authorize('delete', $department);
        abort_if($department->users()->exists(), 409, 'Users still have this department. Move them first, or make it inactive.');
        $department->delete();

        return response()->noContent();
    }
}
