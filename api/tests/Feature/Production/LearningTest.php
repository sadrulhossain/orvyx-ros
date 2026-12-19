<?php

use App\Models\Order;
use App\Support\Learning;

beforeEach(function () {
    $this->f = floorFixtures();
    actingAsRole('planner', [...orderPermissions(), 'line_plans.view', 'line_plans.update']);
});

it('requires authentication and permission', function () {
    actingAsRole('nobody');
    $this->getJson('/api/v1/planner-values?garment_type=woven_shirt')->assertForbidden();
    $this->putJson('/api/v1/planner-values', ['garment_type' => 'woven_shirt', 'kind' => 'rate', 'value' => 80])->assertForbidden();

    auth()->forgetGuards();
    $this->getJson('/api/v1/planner-values?garment_type=woven_shirt')->assertUnauthorized();
});

it('suggests nothing without data', function () {
    $id = floorOrder($this, $this->f, [[$this->f['red'], $this->f['m'], 100]]);

    $this->getJson("/api/v1/orders/{$id}/suggestions")->assertOk()->assertJsonPath('data.lines', null)->assertJsonPath('data.setups', []);
    $this->getJson('/api/v1/planner-values?garment_type=woven_shirt')->assertOk()->assertJsonPath('data.rate', null)->assertJsonPath('data.mmp', []);
});

it('learns the rate, the machine-minutes and the ramp from a finished order', function () {
    $id = finishedOrder($this);
    $values = app(Learning::class)->values('woven_shirt');

    expect($values['rate']['value'])->toEqual(84)
        ->and($values['rate']['orders'])->toBe(1)
        // The sample line: 40 machines at 84 an hour.
        ->and(round(array_sum(array_column($values['mmp'], 'value')), 2))->toBe(28.57)
        ->and(round($values['mmp']['cuff']['value'], 2))->toBe(1.43)
        ->and(round($values['ramp'][1]['value'], 1))->toBe(12.0)
        ->and(round($values['ramp'][2]['value'], 1))->toBe(28.5);

    $setup = Order::findOrFail($id)->lineSetups()->with('processes.machines')->firstOrFail();
    $at = app(Learning::class)->processes($values, $setup, 100);

    // 2.38 machines rounded up; the cuff holds the line to 84 an hour.
    expect($at['processes'][0])->toMatchArray(['name' => 'Cuff', 'allocated' => 2, 'needed' => 3, 'difference' => 1, 'balance' => 1.5, 'capacity' => 84.0])
        ->and($at['capacity'])->toBe(84.0);

    $this->putJson('/api/v1/planner-values', ['garment_type' => 'woven_shirt', 'kind' => 'smv', 'subject' => 'cuff', 'value' => 1])->assertOk();
    $timed = app(Learning::class)->processes(app(Learning::class)->values('woven_shirt'), $setup, 100)['processes'][0];
    // 2286 pieces x 1 minute / (2 operators x 40 hours x 60); one minute against 1.43 machine-minutes.
    expect($timed['efficiency'])->toBe(47.6)->and($timed['observed_efficiency'])->toBe(70.0);

    $this->getJson("/api/v1/orders/{$id}/suggestions")->assertOk()
        ->assertJsonPath('data.setups.0.cumulative.0.actual', 80)
        ->assertJsonPath('data.setups.0.cumulative.1.actual', 270)
        ->assertJsonPath('data.lines.chosen', 1);
});

it('leaves an abnormal order out', function () {
    finishedOrder($this, 'PO-L2', abnormal: true);

    expect(app(Learning::class)->values('woven_shirt')['rate'])->toBeNull();
});

it('takes a typed value over the learned one', function () {
    $put = fn (array $data) => $this->putJson('/api/v1/planner-values', ['garment_type' => 'woven_shirt', ...$data])->assertOk();

    $put(['kind' => 'rate', 'value' => 80]);
    $put(['kind' => 'smv', 'subject' => 'cuff', 'value' => 1.0]);
    $put(['kind' => 'mmp', 'subject' => 'cuff', 'value' => 1.25])->assertJsonPath('data.mmp.0.orders', 0);

    $values = app(Learning::class)->values('woven_shirt');
    // 50000 pieces in 15 days of 8 hours at 80 an hour: 5 lines make 48000.
    expect(app(Learning::class)->lines($values, 50000, 15, 8))->toMatchArray(['lines_needed' => 5.21, 'lines_with_ramp' => null, 'orders' => 0]);

    $put(['kind' => 'rate', 'value' => null])->assertJsonPath('data.rate', null);
});
