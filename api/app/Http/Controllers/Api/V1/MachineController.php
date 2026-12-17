<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMachineRequest;
use App\Http\Requests\Api\V1\UpdateMachineRequest;
use App\Http\Resources\Api\V1\MachineResource;
use App\Models\Machine;
use App\Support\Csv;
use App\Support\CsvImport;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MachineController extends Controller
{
    /**
     * List machine records
     *
     * `search`, `sort` (prefix `-` to reverse), filters `line_id`, `active`, and `all=1` to skip paging.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Machine::class);

        return MachineResource::collection(ListQuery::get(
            Machine::query()->with(['line', 'floor.building']),
            $request,
            search: ['code', 'name', 'machine_type', 'tag_number'],
            sortable: ['code', 'name', 'machine_type', 'status'],
            filters: ['line_id' => 'integer', 'building_floor_id' => 'integer', 'status' => 'string', 'machine_type' => 'string', 'active' => 'boolean'],
            default: 'code',
        ));
    }

    /** Show a machine */
    public function show(Machine $machine): MachineResource
    {
        Gate::authorize('view', $machine);

        return new MachineResource($machine->load(['line', 'floor.building']));
    }

    /** Create a machine */
    public function store(StoreMachineRequest $request): MachineResource
    {
        return new MachineResource(Machine::query()->create($request->validated())->load(['line', 'floor.building']));
    }

    /** Update a machine */
    public function update(UpdateMachineRequest $request, Machine $machine): MachineResource
    {
        $machine->update($request->validated());

        return new MachineResource($machine->load(['line', 'floor.building']));
    }

    /** Delete a machine */
    public function destroy(Machine $machine): Response
    {
        Gate::authorize('delete', $machine);

        $machine->delete();

        return response()->noContent();
    }

    /** Export as CSV */
    public function export(): StreamedResponse
    {
        Gate::authorize('viewAny', Machine::class);

        return Csv::download('machines.csv', ['code', 'name', 'machine_type', 'tag_number', 'status', 'active'], Machine::query()->orderBy('code')->lazy()->map(fn (Machine $row) => [
            $row->code, $row->name, $row->machine_type, $row->tag_number, $row->status, $row->active ? 'yes' : 'no',
        ]));
    }

    /**
     * Import from CSV
     *
     * Columns `code`, `name`, `machine_type`, `tag_number`, `status`. All or nothing: `errors` lists each bad line.
     */
    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', Machine::class);
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:1024']])['file'];
        $fields = array_intersect_key(StoreMachineRequest::fields(null), array_flip(['code', 'name', 'machine_type', 'tag_number', 'status']));
        $report = CsvImport::run($file, $fields, fn (array $row) => Machine::query()->create(array_filter($row, fn ($value) => $value !== null)), unique: ['code']);

        return response()->json(['data' => $report], $report['errors'] === [] ? 200 : 422);
    }
}
