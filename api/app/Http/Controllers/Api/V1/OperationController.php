<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreOperationRequest;
use App\Http\Requests\Api\V1\UpdateOperationRequest;
use App\Http\Resources\Api\V1\OperationResource;
use App\Models\DefectEntry;
use App\Models\Operation;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationController extends Controller
{
    /**
     * List operation records
     *
     * `search`, `sort` (prefix `-` to reverse), filters `active`, and `all=1` to skip paging.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Operation::class);

        return OperationResource::collection(ListQuery::get(
            Operation::query(),
            $request,
            search: ['code', 'name', 'machine_type'],
            sortable: ['code', 'name', 'smv'],
            filters: ['active' => 'boolean'],
            default: 'code',
        ));
    }

    /** Show a operation */
    public function show(Operation $operation): OperationResource
    {
        Gate::authorize('view', $operation);

        return new OperationResource($operation);
    }

    /** Create a operation */
    public function store(StoreOperationRequest $request): OperationResource
    {
        return new OperationResource(Operation::query()->create($request->validated()));
    }

    /** Update a operation */
    public function update(UpdateOperationRequest $request, Operation $operation): OperationResource
    {
        $operation->update($request->validated());

        return new OperationResource($operation);
    }

    /** Delete a operation */
    public function destroy(Operation $operation): Response
    {
        Gate::authorize('delete', $operation);

        if ($operation->breakdowns()->exists()) {
            throw ValidationException::withMessages(['operation' => 'Cannot delete: style operation breakdowns use it. Set it inactive instead.']);
        }

        if (DefectEntry::query()->where('operation_id', $operation->id)->exists()) {
            throw ValidationException::withMessages(['operation' => 'Cannot delete: defects name it. Set it inactive instead.']);
        }

        $operation->delete();

        return response()->noContent();
    }

    /** Export as CSV */
    public function export(): StreamedResponse
    {
        Gate::authorize('viewAny', Operation::class);

        return Csv::download('operations.csv', ['code', 'name', 'stage_type', 'machine_type', 'smv', 'active'], Operation::query()->orderBy('code')->lazy()->map(fn (Operation $row) => [
            $row->code, $row->name, $row->stage_type, $row->machine_type, $row->smv, $row->active ? 'yes' : 'no',
        ]));
    }

    /**
     * Import from CSV
     *
     * Columns `code`, `name`, `stage_type`, `machine_type`, `smv`. All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', Operation::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];
        $fields = array_intersect_key(StoreOperationRequest::fields(null), array_flip(['code', 'name', 'stage_type', 'machine_type', 'smv']));
        $report = CsvImport::run($file, $fields, fn (array $row) => Operation::query()->create(array_filter($row, fn ($value) => $value !== null)), unique: ['code']);

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
