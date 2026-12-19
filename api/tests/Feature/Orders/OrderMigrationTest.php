<?php

use Illuminate\Support\Facades\DB;

// The upgrade of a store installation's orders and plans to the single order model: nothing is lost.

beforeEach(function (): void {
    // A schema of its own, built up to the migration before the merge. The test transaction rolls it back.
    DB::statement('create schema upgrade');
    DB::statement('set local search_path to upgrade');

    foreach (glob(database_path('migrations/*.php')) as $file) {
        if (basename($file) >= '2026_12_18_000300') {
            break;
        }

        (require $file)->up();
    }

    $this->migration = require database_path('migrations/2026_12_18_000300_merge_orders_and_plans.php');
});

it('carries quantities, materials, packing, dates and shade lots over', function (): void {
    $add = fn (string $table, array $row): int => (int) DB::table($table)->insertGetId($row + ['created_at' => now(), 'updated_at' => now()]);

    $unit = $add('units', ['code' => 'm', 'name' => 'Metre']);
    $category = $add('material_categories', ['name' => 'Fabric', 'code' => 'Fabric', 'division' => 'fabric']);
    $fabric = $add('materials', ['code' => 'FAB', 'name' => 'Jersey', 'material_category_id' => $category, 'unit_id' => $unit]);
    [$navy, $white] = [$add('colours', ['name' => 'Navy', 'code' => 'Navy']), $add('colours', ['name' => 'White', 'code' => 'White'])];
    $size = $add('sizes', ['name' => 'M', 'code' => 'M']);
    $buyer = $add('buyers', ['code' => 'B1', 'name' => 'Acme']);
    $style = $add('styles', ['code' => 'ST-1', 'name' => 'Polo', 'buyer_id' => $buyer]);
    $orderRow = ['buyer_id' => $buyer, 'style_id' => $style, 'order_date' => '2026-12-01'];
    $order = $add('orders', $orderRow + ['number' => 'PO-1', 'status' => 'confirmed', 'buyer_reference' => 'BR-9', 'ship_date' => '2027-02-01', 'packing_method' => 'solid_assorted', 'pieces_per_carton' => 24]);
    $empty = $add('orders', $orderRow + ['number' => 'PO-2', 'status' => 'draft']);

    foreach ([[$navy, 100], [$white, 51]] as [$colour, $quantity]) {
        $add('order_lines', ['order_id' => $order, 'colour_id' => $colour, 'size_id' => $size, 'quantity' => $quantity]);
    }

    $plan = $add('order_plans', ['order_id' => $order, 'materials_due' => '2026-12-15', 'production_start' => '2026-12-20', 'production_end' => '2027-01-20']);
    $add('order_plans', ['order_id' => $empty]);
    // One line for everything and one more for white only.
    $add('plan_materials', ['order_plan_id' => $plan, 'material_id' => $fabric, 'consumption' => '1.2345', 'wastage_percent' => '3.5']);
    $add('plan_materials', ['order_plan_id' => $plan, 'material_id' => $fabric, 'colour_id' => $white, 'consumption' => '1', 'wastage_percent' => '0']);
    $add('batches', ['order_plan_id' => $plan, 'number' => 1, 'colour_id' => $navy, 'size_id' => $size, 'quantity' => 100, 'shade_lot' => 'A-1']);

    $this->migration->up();

    $moved = DB::table('orders')->where('id', $order)->first();
    expect($moved)->buyer_po->toBe('BR-9')->delivery_date->toBe('2027-02-01')->status->toBe('planned')
        ->and(DB::table('orders')->where('id', $empty)->value('status'))->toBe('draft')
        ->and(DB::table('packing_rules')->where('order_id', $order)->first())->method->toBe('size_ratio')->pieces_per_carton->toBe(24)
        ->and(DB::table('order_bom_lines')->where('order_id', $order)->orderBy('id')->pluck('consumption')->all())->toBe(['1.2345', '1.0000'])
        // 151 x 1.2345 x 1.035 rounded up to 4 decimals, plus 51 x 1 for white.
        ->and(DB::table('plan_materials')->where('order_plan_id', $plan)->pluck('required_quantity')->all())->toBe(['243.9339'])
        ->and(DB::table('order_plans')->pluck('order_id')->all())->toBe([$order])
        ->and(DB::table('order_plans')->first())->material_need_by->toBe('2026-12-15')->cutting_start->toBe('2026-12-20')->finishing_start->toBe('2027-01-20')
        ->and(DB::table('batches')->first())->order_id->toBe($order)->shade_lot->toBe('A-1');
});
