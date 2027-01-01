<?php

use App\Models\Bundle;
use App\Models\Buyer;
use App\Models\Colour;
use App\Models\HourlyCount;
use App\Models\Line;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Order;
use App\Models\Section;
use App\Models\Size;
use App\Models\Style;
use App\Models\Unit;
use App\Support\Analytics;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Fixtures of the production floor tests.

/** The master data the floor tests expect: the seeded units and sizes, and a fabric category. */
function floorMasterData(): void
{
    if (! test()->databaseIsSeeded()) {
        test()->seed();
    }

    MaterialCategory::query()->firstOrCreate(['name' => 'Fabric'], ['code' => 'FABRIC', 'division' => 'fabric']);
    MaterialCategory::query()->where('name', 'Fabric')->update(['code' => 'FABRIC']);

    foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $i => $code) {
        Size::query()->firstOrCreate(['name' => $code], ['code' => $code, 'sort' => ($i + 1) * 10]);
    }

    foreach (['pcs' => 'Piece', 'm' => 'Metre'] as $code => $name) {
        Unit::query()->firstOrCreate(compact('code'), compact('name'));
    }
}

/**
 * Master data plus a style whose bill of materials is: 1.5 m of fabric per shirt (4% wastage), and one extra
 * button per XL shirt.
 *
 * @return array{style: Style, red: int, blue: int, m: int, xl: int, fabric: int, button: int}
 */
function floorFixtures(): array
{
    floorMasterData();

    $id = fn (string $model, string $code) => $model::query()->where('code', $code)->value('id');
    $buyer = Buyer::create(['code' => 'ACME', 'name' => 'Acme']);
    $red = Colour::create(['code' => 'RED', 'name' => 'Red'])->id;
    $blue = Colour::create(['code' => 'BLUE', 'name' => 'Blue'])->id;
    $xl = $id(Size::class, 'XL');
    $material = fn (string $code, string $unit, string $wastage) => Material::create([
        'code' => $code, 'name' => $code, 'unit_id' => $id(Unit::class, $unit),
        'material_category_id' => $id(MaterialCategory::class, 'FABRIC'), 'wastage_percent' => $wastage,
    ])->id;
    $fabric = $material('FAB', 'm', '4');
    $button = $material('BTN', 'pcs', '0');

    $style = Style::create(['code' => 'SH1', 'name' => 'Shirt', 'buyer_id' => $buyer->id, 'garment_type' => 'woven_shirt']);
    $style->bomLines()->create(['material_id' => $fabric, 'consumption' => '1.5', 'wastage_percent' => '4']);
    $style->bomLines()->create(['material_id' => $button, 'size_id' => $xl, 'consumption' => '1']);

    return ['style' => $style, 'red' => $red, 'blue' => $blue, 'm' => $id(Size::class, 'M'), 'xl' => $xl, 'fabric' => $fabric, 'button' => $button];
}

/** @return list<string> */
function orderPermissions(): array
{
    return [
        'styles.view', 'styles.create', 'styles.update', 'styles.delete',
        'orders.view', 'orders.create', 'orders.update', 'orders.delete',
        'order_plans.view', 'order_plans.create', 'order_plans.update', 'order_plans.delete',
        'material_readiness.view',
    ];
}

/** @param  list<array{int, int, int}>  $lines  colour, size, quantity */
function floorOrder(object $test, array $f, array $lines, string $number = 'PO-1'): int
{
    $id = $test->postJson('/api/v1/orders', [
        'number' => $number, 'style_id' => $f['style']->id, 'order_date' => '2026-12-01', 'delivery_date' => '2027-03-01',
    ])->assertCreated()->json('data.id');

    $test->putJson("/api/v1/orders/{$id}/lines", ['lines' => array_map(fn ($l) => ['colour_id' => $l[0], 'size_id' => $l[1], 'quantity' => $l[2]], $lines)])->assertOk();

    return $id;
}

function liveCount(object $test, string $stage, int $hour, int $in, int $out): void
{
    $test->postJson('/api/v1/floor/counts', [
        'line_id' => $test->line->id, 'order_id' => $test->order, 'stage_key' => $stage,
        'work_date' => $test->day, 'hour' => $hour, 'quantity_in' => $in, 'quantity_out' => $out,
    ])->assertCreated();
}

/** Every stage that feeds $key, directly or not. Fails on a cycle or an unknown stage. */
function upstream(array $stages, string $key, array $path = []): array
{
    expect($path)->not->toContain($key);

    $all = [];

    foreach ($stages[$key]['after'] as $before) {
        expect($stages)->toHaveKey($before);
        $all = [...$all, $before, ...upstream($stages, $before, [...$path, $key])];
    }

    return array_values(array_unique($all));
}

/** These tests wash the pieces before the end-of-line check, as some factories arrange their template. */
function washBeforeCheck(int $order): void
{
    $stages = Order::findOrFail($order)->stages()->get()->keyBy('key');
    $at = $stages['inline_qc']->sort;
    Order::findOrFail($order)->stages()->where('sort', '>=', $at)->increment('sort');
    $stages['washing']->update(['after' => ['assembly'], 'sort' => $at]);
    $stages['inline_qc']->update(['after' => ['washing']]);
    $stages['label_attach']->update(['after' => ['button_qc']]);
}

/** @return list<string> */
function floorPermissions(): array
{
    return [
        ...productionPermissions(),
        'floor_tracking.view', 'floor_tracking.create', 'floor_tracking.delete', 'floor_tracking.all_lines',
        'outsourced_jobs.view', 'outsourced_jobs.create', 'outsourced_jobs.update', 'outsourced_jobs.delete',
        'quality.view', 'quality.create', 'quality.delete',
        'inspections.view', 'inspections.create', 'inspections.update', 'inspections.delete',
        'defect_codes.view', 'defect_codes.create', 'defect_codes.update', 'defect_codes.delete',
        'line_staff.view', 'line_staff.update',
    ];
}

/** Cuts 20 red M shirts into one bundle (one marker position, 20 plies); returns the lay. */
function cutShirts(object $test): int
{
    approveOrder($test, $test->order);
    $id = $test->postJson("/api/v1/orders/{$test->order}/lays", [
        'line_id' => cuttingTable(), 'material_id' => $test->f['fabric'], 'colour_id' => $test->f['red'], 'marker_length' => 1.5, 'lay_date' => '2026-12-08',
        'ratio' => [['size_id' => $test->f['m'], 'pieces' => 1]],
        'rolls' => [['roll_number' => 'R1', 'shade_lot' => 'A', 'plies' => 20, 'fabric_used' => 30]],
    ])->json('data.lays.0.id');
    $test->postJson("/api/v1/lays/{$id}/cut")->assertOk();

    return $id;
}

/** @param  array<string, mixed>  $extra */
function count_(object $test, string $stage, int $in, int $out, array $extra = []): mixed
{
    return $test->postJson('/api/v1/floor/counts', [
        'line_id' => $test->line->id, 'order_id' => $test->order, 'stage_key' => $stage,
        'work_date' => $test->day, 'hour' => 9, 'quantity_in' => $in, 'quantity_out' => $out, ...$extra,
    ]);
}

/** Passes `$pieces` through every sub-assembly and puts them into assembly. */
function feedAssembly(object $test, int $pieces): void
{
    $prep = makeLine('P1', 'sub_assembly');

    foreach (['collar', 'cuff', 'sleeve', 'front', 'back'] as $stage) {
        count_($test, $stage, $pieces, $pieces, ['line_id' => $prep->id])->assertCreated();
    }

    count_($test, 'assembly', $pieces, 0)->assertCreated();
}

/** @param  array<string, mixed>  $extra */
function defect(object $test, string $action, int $quantity, array $extra = []): mixed
{
    return $test->postJson('/api/v1/quality/defects', [
        'line_id' => $test->line->id, 'order_id' => $test->order, 'stage_key' => 'inline_qc', 'work_date' => $test->day, 'hour' => 10,
        'defect_code' => 'open_seam', 'quantity' => $quantity, 'action' => $action, 'operator_ref' => 'E-12', ...$extra,
    ]);
}

function enter(object $test, int $line, string $date, int $hour, int $quantity)
{
    return $test->postJson('/api/v1/hourly-counts', ['order_id' => $test->order, 'line_id' => $line, 'work_date' => $date, 'hour' => $hour, 'quantity' => $quantity]);
}

/**
 * A finished order of 10000 pieces on one line for 15 days with 40 machines (2 on the cuff): 80 pieces the first day,
 * 190 the second, then 84 an hour.
 */
function finishedOrder(object $test, string $number = 'PO-L1', bool $abnormal = false): int
{
    $id = floorOrder($test, $test->f, [[$test->f['red'], $test->f['m'], 10000]], $number);
    Order::findOrFail($id)->forceFill(['status' => 'delivered', 'is_abnormal' => $abnormal])->save();
    $line = makeLine("L-{$number}", 'sewing')->id;
    $now = ['created_at' => now(), 'updated_at' => now()];
    $setup = DB::table('order_line_setups')->insertGetId(['order_id' => $id, 'line_id' => $line, 'start_date' => '2026-11-01', 'end_date' => '2026-11-15', ...$now]);

    foreach ([['cuff', 'Cuff', 2], ['body', 'Body', 38]] as $i => [$key, $name, $machines]) {
        $process = DB::table('order_line_setup_processes')->insertGetId(['order_line_setup_id' => $setup, 'sequence' => $i + 1, 'process_key' => $key, 'name' => $name, 'operators' => $machines, ...$now]);
        DB::table('order_line_setup_machines')->insert(['order_line_setup_process_id' => $process, 'machine_type' => 'Lockstitch', 'quantity' => $machines, ...$now]);
    }

    $days = [array_fill(0, 8, 10), [...array_fill(0, 7, 24), 22], ...array_fill(0, 3, array_fill(0, 8, 84))];

    foreach ($days as $d => $hours) {
        foreach ($hours as $h => $quantity) {
            HourlyCount::query()->create([
                'order_id' => $id, 'line_id' => $line, 'garment_type' => 'woven_shirt', 'work_date' => Carbon::parse('2026-11-01')->addDays($d)->format('Y-m-d'),
                'day_number' => $d + 1, 'hour' => 8 + $h, 'quantity' => $quantity,
            ]);
        }
    }

    return $id;
}

/** @param  array<string, mixed>  $extra */
function packCartons(object $test, int $count, int $quantity = 10, array $extra = []): mixed
{
    return $test->postJson("/api/v1/orders/{$test->order}/cartons", [
        'line_id' => $test->line->id, 'work_date' => $test->day, 'hour' => 9, 'count' => $count,
        'lines' => [['colour_id' => $test->f['red'], 'size_id' => $test->f['m'], 'quantity' => $quantity]], ...$extra,
    ]);
}

function confirmedOrder(object $test, int $quantity, string $number): int
{
    $id = floorOrder($test, $test->f, [[$test->f['red'], $test->f['m'], $quantity]], $number);
    $test->patchJson("/api/v1/orders/{$id}/status", ['status' => 'confirmed'])->assertOk();

    return $id;
}

function setupBody(Line $line, array $processes, string $from = '2026-12-20', string $to = '2027-01-03'): array
{
    return ['line_id' => $line->id, 'start_date' => $from, 'end_date' => $to, 'processes' => $processes];
}

/** @return list<string> */
function productionPermissions(): array
{
    $crud = fn (string $m) => ["{$m}.view", "{$m}.create", "{$m}.update", "{$m}.delete"];

    return [
        ...orderPermissions(), ...$crud('sections'), ...$crud('lines'), ...$crud('machines'), ...$crud('operations'),
        'process_templates.view', 'process_templates.update', 'line_loading.view', 'line_loading.create', 'line_loading.delete', ...$crud('cutting'),
    ];
}

/** A planned order of 30 red M and 13 red XL shirts. */
function plannedOrder(object $test): int
{
    $f = $test->f;
    $id = floorOrder($test, $f, [[$f['red'], $f['m'], 30], [$f['red'], $f['xl'], 13]]);
    $test->patchJson("/api/v1/orders/{$id}/status", ['status' => 'confirmed'])->assertOk();
    $test->putJson("/api/v1/orders/{$id}/plan", ['batch_size' => 12, 'material_need_by' => '2026-12-15', 'cutting_start' => '2026-12-20'])->assertOk();
    approveOrder($test, $id);

    return $id;
}

function approveOrder(object $test, int $id): void
{
    $test->putJson("/api/v1/orders/{$id}/approval", ['approval_date' => '2026-12-01', 'approval_reference' => 'APP-1', 'approved_by' => 'Buyer QA'])->assertOk();
}

function cuttingTable(string $code = 'CT9'): int
{
    return Line::query()->where('code', $code)->value('id') ?? makeLine($code, 'cutting')->id;
}

function makeLine(string $code, string $type, int $operators = 20): Line
{
    $section = Section::firstOrCreate(['code' => strtoupper($type)], ['name' => $type, 'stage_type' => $type]);

    return Line::create(['code' => $code, 'name' => $code, 'section_id' => $section->id, 'operators' => $operators]);
}

/** 50000 pieces over 15 days in US dollars at 123 taka. */
function newQuotation(object $test, array $extra = []): int
{
    return $test->postJson('/api/v1/quotations', [
        'number' => 'Q-1', 'style_id' => $test->f['style']->id, 'currency' => 'USD', 'exchange_rate' => '123',
        'order_quantity' => 50000, 'production_days' => 15, 'lines_required' => 5, 'normal_rate' => 80, ...$extra,
    ])->assertSuccessful()->json('data.id');
}

/** The worked example: goods 36.50, manufacturing 4.55, profit 9.40 per batch. */
function exampleSheet(object $test, array $extra = []): array
{
    $sizes = Size::query()->pluck('id', 'code');

    return [
        'goods' => [
            ['material_id' => $test->f['fabric'], 'description' => 'Fabric', 'unit_label' => 'm', 'quantity' => '18', 'unit_price' => '1.4'],
            ['material_id' => $test->f['button'], 'description' => 'Buttons', 'unit_label' => 'pcs', 'quantity' => '120', 'unit_price' => '0.02'],
        ],
        'lumps' => array_map(fn (array $l) => ['description' => $l[0], 'amount' => $l[1]], [['Wash', '3'], ['Carton and poly', '2.5'], ['Board', '1.2'], ['Hang tag', '1'], ['Safety pins and clips', '1.2']]),
        'costs' => ['building' => '0.6', 'machinery' => '0.8', 'utility' => '0.5', 'salary' => '1.9', 'commercial' => '0.3', 'transport' => '0.3', 'risk' => '0.15'],
        'profit_amount' => '9.40',
        'colours' => [['colour_id' => $test->f['red']], ['colour_id' => $test->f['blue']]],
        'size_ratio' => array_map(fn (string $code, int $pieces) => ['size_id' => $sizes[$code], 'pieces' => $pieces], ['S', 'M', 'L', 'XL', 'XXL'], [2, 3, 4, 2, 1]),
        ...$extra,
    ];
}

/** @param  array<string, string>  $headers */
function stationCount(object $test, array $headers = []): mixed
{
    return $test->postJson('/api/v1/floor/counts', [
        'line_id' => $test->line->id, 'order_id' => $test->order, 'stage_key' => 'assembly',
        'work_date' => Analytics::today(), 'hour' => 9, 'quantity_in' => 5,
    ], $headers);
}

/** @return list<string> */
function stationPermissions(): array
{
    return [
        ...productionPermissions(), 'stations.view', 'stations.record', 'stations.assign', 'floor_tracking.view', 'floor_tracking.all_lines',
        'cartons.view', 'cartons.create', 'floor_reports.production', 'floor_reports.quality', 'floor_reports.fabric', 'floor_reports.stations', 'floor_reports.rework',
    ];
}

/** @param  list<string>  $keys */
function onlyStages(int $order, array $keys): void
{
    Order::findOrFail($order)->stages()->whereNotIn('key', $keys)->update(['enabled' => false]);
}

function enterStation(object $test, int $in, int $out): mixed
{
    return $test->putJson('/api/v1/stations/thread_cutting/counts', ['order_id' => $test->order, 'work_date' => $test->day, 'in' => $in, 'out' => $out]);
}

function ledger(object $test, string $stage): array
{
    return collect($test->getJson("/api/v1/orders/{$test->order}/progress")->json('data'))->firstWhere('key', $stage);
}

/** A style using fabric (all garments) and a size label (size M only), two colours and two sizes. */
function orderFixtures(): array
{
    $category = MaterialCategory::query()->create(['name' => 'Fabric', 'division' => 'fabric'])->id;
    $unit = Unit::query()->create(['code' => 'm', 'name' => 'Metre'])->id;
    $material = fn (string $code) => Material::query()->create(['code' => $code, 'name' => $code, 'material_category_id' => $category, 'unit_id' => $unit])->id;
    [$navy, $white] = [Colour::query()->create(['name' => 'Navy'])->id, Colour::query()->create(['name' => 'White'])->id];
    [$m, $l] = [Size::query()->create(['name' => 'M'])->id, Size::query()->create(['name' => 'L'])->id];
    $style = Style::query()->create(['code' => 'ST-1', 'name' => 'Polo']);
    $fabric = $material('FAB');
    $label = $material('LBL');
    $style->bomLines()->create(['material_id' => $fabric, 'consumption' => '1.2345', 'wastage_percent' => '3.5']);
    $style->bomLines()->create(['material_id' => $label, 'size_id' => $m, 'consumption' => '1', 'wastage_percent' => '0']);

    return compact('navy', 'white', 'm', 'l', 'style', 'fabric', 'label') + ['buyer' => Buyer::query()->create(['code' => 'B1', 'name' => 'Acme'])->id];
}
