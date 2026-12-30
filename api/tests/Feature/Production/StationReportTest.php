<?php

use App\Models\AuditLog;
use App\Models\Line;
use App\Models\Operator;
use App\Models\Order;
use App\Models\StageCount;
use App\Models\Style;
use App\Models\User;
use App\Support\Analytics;
use Database\Seeders\ProductionDemoSeeder;
use Database\Seeders\ProductionModuleSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->f = floorFixtures();
    $this->seed(ProductionModuleSeeder::class);
    $this->user = actingAsRole('station_t', [
        ...productionPermissions(),
        'floor_tracking.view', 'floor_tracking.create', 'floor_tracking.all_lines',
        'floor_reports.production', 'floor_reports.quality', 'floor_reports.fabric', 'floor_reports.stations', 'floor_reports.rework', 'operators.view', 'operators.create', 'operators.update', 'operators.delete',
    ]);
    $this->order = plannedOrder($this);
    $this->line = makeLine('L1', 'sewing', 10);
    Order::find($this->order)->stages()->where('key', '!=', 'assembly')->update(['enabled' => false]);
    $this->operator = $this->postJson('/api/v1/operators', ['code' => '101', 'name' => 'Rina', 'pin' => '4321'])->assertCreated()->json('data.id');
});

it('protects reports and operators', function () {
    actingAsRole('nobody');

    foreach (['floor-reports/production', 'floor-reports/production/export', 'operators'] as $path) {
        $this->getJson("/api/v1/{$path}")->assertForbidden();
    }

    $this->postJson('/api/v1/operators', [])->assertForbidden();
    $this->patchJson("/api/v1/operators/{$this->operator}", [])->assertForbidden();
    $this->deleteJson("/api/v1/operators/{$this->operator}")->assertForbidden();
    $this->putJson("/api/v1/station-users/{$this->user->id}", ['is_station' => false])->assertForbidden();

    auth()->forgetGuards();
    $this->getJson('/api/v1/operators')->assertUnauthorized();
});

it('asks a station for an operator PIN and keeps who made the entry', function () {
    stationCount($this)->assertCreated();
    $this->putJson("/api/v1/station-users/{$this->user->id}", ['is_station' => true])->assertNoContent();
    $this->user->refresh();

    stationCount($this)->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['operator_pin']]]);
    stationCount($this, ['X-Operator-Code' => '101', 'X-Operator-Pin' => '0000'])->assertUnprocessable();
    stationCount($this, ['X-Operator-Code' => '101', 'X-Operator-Pin' => '4321'])->assertCreated();

    $count = StageCount::query()->latest('id')->firstOrFail();
    expect($count->getAttribute('operator_id'))->toBe($this->operator)
        ->and(AuditLog::query()->where('event', 'pin_failed')->count())->toBe(1)
        ->and(AuditLog::query()->where('auditable_type', 'StageCount')->latest('id')->value('user_label'))->toEndWith('(operator 101)')
        ->and(json_encode(AuditLog::query()->where('auditable_type', 'Operator')->pluck('new_values')))->not->toContain('$2y$');

    // Reading needs no PIN.
    $this->getJson('/api/v1/floor/orders')->assertOk();
});

it('locks an operator after repeated wrong PINs until a new PIN is given', function () {
    $this->user->forceFill(['is_station' => true])->save();
    $good = ['X-Operator-Code' => '101', 'X-Operator-Pin' => '4321'];

    foreach (range(1, 5) as $ignored) {
        stationCount($this, ['X-Operator-Code' => '101', 'X-Operator-Pin' => '9999'])->assertUnprocessable();
    }

    stationCount($this, $good)->assertUnprocessable();
    expect(AuditLog::query()->where('event', 'pin_locked')->exists())->toBeTrue();

    Operator::findOrFail($this->operator)->update(['locked_until' => now()->subMinute()]);
    stationCount($this, $good)->assertCreated();
});

it('keeps an operator who has entries and never makes the superadmin a station', function () {
    $this->user->forceFill(['is_station' => true])->save();
    stationCount($this, ['X-Operator-Code' => '101', 'X-Operator-Pin' => '4321'])->assertCreated();
    $this->user->forceFill(['is_station' => false])->save();

    $this->deleteJson("/api/v1/operators/{$this->operator}")->assertUnprocessable();

    $root = User::factory()->create();
    $root->assignRole(Role::findOrCreate(config('access.superadmin_role'), 'api'));
    $this->putJson("/api/v1/station-users/{$root->id}", ['is_station' => true])->assertUnprocessable();
});

it('reports production for a period, on screen and as CSV', function () {
    stationCount($this)->assertCreated();
    $today = Analytics::today();

    $this->getJson("/api/v1/floor-reports/production?from={$today}&to={$today}")->assertOk()
        ->assertJsonPath('data.rows.0.1', 'L1')->assertJsonPath('data.rows.0.4', 5);
    $this->getJson('/api/v1/floor-reports/quality')->assertOk()->assertJsonPath('data.rows', []);
    $this->getJson('/api/v1/floor-reports/fabric')->assertOk()->assertJsonCount(7, 'data.columns');
    $this->getJson('/api/v1/floor-reports/production?from=2026-01-01&to=2026-12-01')->assertUnprocessable();
    $this->getJson('/api/v1/floor-reports/payroll')->assertNotFound();
    // Narrowed to one order, on screen and in the file.
    $this->getJson("/api/v1/floor-reports/production?order={$this->order}")->assertOk()->assertJsonCount(1, 'data.rows');
    $this->getJson('/api/v1/floor-reports/production?order=999999')->assertOk()->assertJsonPath('data.rows', []);
    $this->getJson('/api/v1/floor-reports/production?order=general')->assertUnprocessable();
    expect($this->get('/api/v1/floor-reports/production/export?order=999999')->assertOk()->streamedContent())->not->toContain('L1');

    foreach (['quality', 'fabric', 'stations', 'rework'] as $report) {
        $this->getJson("/api/v1/floor-reports/{$report}?order={$this->order}")->assertOk();
    }

    expect($this->get('/api/v1/floor-reports/production/export')->assertOk()->streamedContent())->toContain('Date,Line,Order', 'L1');
});

it('writes sign-in and failed sign-in to the audit log', function () {
    $user = User::factory()->create(['password' => 'correct-horse-battery']);

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertRedirect();
    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertRedirect();
    $this->get('/logout')->assertRedirect();

    expect(AuditLog::query()->whereIn('event', ['sign_in_failed', 'signed_in', 'signed_out'])->orderBy('id')->pluck('event')->all())
        ->toBe(['sign_in_failed', 'signed_in', 'signed_out']);
});

it('loads demo data once, on figures the dashboards can show', function () {
    Order::query()->delete();
    Style::query()->delete();
    Line::query()->delete();
    $this->seed(ProductionDemoSeeder::class);
    $this->seed(ProductionDemoSeeder::class);

    expect(Order::query()->count())->toBe(3)
        ->and(StageCount::query()->count())->toBeGreaterThan(0)
        ->and(Operator::query()->where('code', 'DEMO1')->count())->toBe(1);
});
