<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDesignationRequest;
use App\Http\Requests\Api\V1\UpdateDesignationRequest;
use App\Http\Resources\Api\V1\DesignationResource;
use App\Models\Designation;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DesignationController extends Controller
{
    /** List Designations */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Designation::class);

        $query = ListQuery::apply(
            Designation::query(),
            $request,
            search: ['name'],
            sortable: ['name', 'id'],
            filters: ['active' => fn (Builder $q, string $value) => $q->where('active', $value === 'yes')],
            default: 'name',
        );

        return DesignationResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** All designations as id and label, for dropdowns */
    public function options(): JsonResponse
    {
        Gate::authorize('options', Designation::class);
        $rows = Designation::query()->orderBy('name')->get();

        return response()->json(['data' => $rows->map(fn (Designation $m) => ['id' => $m->id, 'label' => $m->name.($m->active ? '' : ' (inactive)')])->values()]);
    }

    /** Show a designation */
    public function show(Designation $designation): DesignationResource
    {
        Gate::authorize('view', $designation);

        return new DesignationResource($designation);
    }

    /** Create a designation */
    public function store(StoreDesignationRequest $request): DesignationResource
    {
        return new DesignationResource(Designation::query()->create($request->validated())->refresh());
    }

    /** Update a designation */
    public function update(UpdateDesignationRequest $request, Designation $designation): DesignationResource
    {
        $designation->update($request->validated());

        return new DesignationResource($designation);
    }

    /** Delete a designation */
    public function destroy(Designation $designation): Response
    {
        Gate::authorize('delete', $designation);
        abort_if($designation->users()->exists(), 409, 'Users still have this designation. Move them first, or make it inactive.');
        $designation->delete();

        return response()->noContent();
    }
}
