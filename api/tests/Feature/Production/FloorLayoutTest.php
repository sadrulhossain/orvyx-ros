<?php

use App\Models\Line;
use App\Models\Machine;

beforeEach(function () {
    $this->f = floorFixtures();
    actingAsRole('planner_t', [...productionPermissions(), 'line_plans.view', 'line_plans.create', 'line_plans.update', 'line_plans.delete']);
    $this->lines = [makeLine('L1', 'sewing', 3), makeLine('L2', 'sewing', 3)];
    foreach ($this->lines as $line) {
        $line->update(['machine_capacity' => 3]);
    }
    $this->machines = [];
    foreach (['A1' => $this->lines[0], 'A2' => $this->lines[0], 'A3' => $this->lines[1], 'A4' => null] as $code => $line) {
        $this->machines[$code] = Machine::create(['code' => $code, 'name' => $code, 'machine_type' => 'Machine A', 'line_id' => $line?->id]);
    }
});

function layoutSetup($test, string $po, Line $line, string $start = '2026-12-20', string $end = '2027-01-03'): array
{
    $order = confirmedOrder($test, 100, $po);
    $id = $test->putJson("/api/v1/orders/{$order}/line-setup", setupBody($line, [['process_key' => 'cuff', 'operators' => 1]], $start, $end))->assertOk()->json('data.setups.0.id');

    return [$order, $id];
}

function place(array $at): array
{
    return ['stations' => array_map(fn (int $p, Machine $m) => ['position' => $p, 'machine_id' => $m->id], array_keys($at), $at)];
}

it('protects the floor layout', function () {
    [, $setup] = layoutSetup($this, 'PO-A', $this->lines[0]);
    actingAsRole('viewer_t', ['line_plans.view']);
    $this->getJson("/api/v1/line-setups/{$setup}/layout")->assertOk();
    $this->putJson("/api/v1/line-setups/{$setup}/layout", ['stations' => []])->assertForbidden();
    $this->postJson("/api/v1/line-setups/{$setup}/layout/copy")->assertForbidden();
    actingAsRole('nobody');
    $this->getJson("/api/v1/line-setups/{$setup}/layout")->assertForbidden();
});

it('starts as a copy of the line and changes without touching the line', function () {
    [, $setup] = layoutSetup($this, 'PO-A', $this->lines[0]);

    $this->getJson("/api/v1/line-setups/{$setup}/layout")->assertOk()
        ->assertJsonPath('data.capacity', 3)
        ->assertJsonCount(2, 'data.stations')
        ->assertJsonPath('data.stations.0.code', 'A1')
        ->assertJsonPath('data.stations.1.position', 2);

    $this->putJson("/api/v1/line-setups/{$setup}/layout", place([1 => $this->machines['A4'], 3 => $this->machines['A1']]))->assertOk()
        ->assertJsonPath('data.stations.0.code', 'A4')
        ->assertJsonPath('data.stations.1.position', 3);
    expect($this->machines['A4']->fresh()->line_id)->toBeNull()
        ->and($this->machines['A2']->fresh()->line_id)->toBe($this->lines[0]->id);

    $this->postJson("/api/v1/line-setups/{$setup}/layout/copy")->assertOk()->assertJsonPath('data.stations.0.code', 'A1')->assertJsonCount(2, 'data.stations');
});

it('refuses a machine in two layouts on overlapping dates', function () {
    [, $one] = layoutSetup($this, 'PO-1', $this->lines[0]);
    [, $two] = layoutSetup($this, 'PO-2', $this->lines[1]);

    $this->putJson("/api/v1/line-setups/{$two}/layout", place([1 => $this->machines['A1']]))->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['stations.0.machine_id']]]);
    expect(collect($this->getJson("/api/v1/line-setups/{$two}/layout")->json('data.machines'))->pluck('code')->all())->toBe(['A3', 'A4']);

    // Once the first order leaves the line, its machines are free.
    $this->deleteJson("/api/v1/line-setups/{$one}")->assertNoContent();
    $this->putJson("/api/v1/line-setups/{$two}/layout", place([1 => $this->machines['A1']]))->assertOk();
});

it('lets a machine move on to a later order, and refuses new dates that would share it', function () {
    layoutSetup($this, 'PO-1', $this->lines[0]);
    [$order, $later] = layoutSetup($this, 'PO-2', $this->lines[1], '2027-02-01', '2027-02-10');

    $this->putJson("/api/v1/line-setups/{$later}/layout", place([1 => $this->machines['A1']]))->assertOk();
    $this->putJson("/api/v1/orders/{$order}/line-setup", setupBody($this->lines[1], [['process_key' => 'cuff', 'operators' => 1]], '2027-01-01', '2027-02-10'))
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['end_date']]]);
});

it('refuses positions beyond the line, repeated machines and machines out of use', function () {
    [, $setup] = layoutSetup($this, 'PO-A', $this->lines[0]);
    $url = "/api/v1/line-setups/{$setup}/layout";

    $this->putJson($url, place([4 => $this->machines['A4']]))->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['stations.0.position']]]);
    $this->putJson($url, place([1 => $this->machines['A4'], 2 => $this->machines['A4']]))->assertUnprocessable();
    $this->machines['A4']->update(['status' => 'maintenance']);
    $this->putJson($url, place([1 => $this->machines['A4']]))->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['stations.0.machine_id']]]);
});
