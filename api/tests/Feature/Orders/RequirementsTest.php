<?php

use App\Models\Batch;
use App\Models\Buyer;
use App\Models\Colour;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Order;
use App\Models\Size;
use App\Models\Style;
use App\Models\Unit;

// The worked example of material requirements: basis, wastage and rounding, in exact decimals.

beforeEach(function (): void {
    $this->seed();
    actingAsRole('admin');
    $this->buyer = Buyer::query()->create(['code' => 'B1', 'name' => 'Acme'])->id;
    $this->style = Style::query()->create(['code' => 'ST-1', 'name' => 'Shirt', 'buyer_id' => $this->buyer])->id;
    $this->category = MaterialCategory::query()->create(['name' => 'Trims', 'division' => 'trims'])->id;
    $this->unit = Unit::query()->where('code', 'pcs')->sole()->id;
});

/** A confirmed order of `$total` pieces over `$count` colours, with no materials yet. */
function splitOrder(object $test, int $total, int $count): int
{
    $colours = array_map(fn (int $i) => ['colour_id' => Colour::query()->create(['name' => "Colour {$i}"])->id], range(1, $count));
    $id = $test->postJson('/api/v1/orders', ['number' => 'PO-X', 'style_id' => $test->style, 'order_date' => '2026-12-01', 'delivery_date' => '2027-03-01'])
        ->assertCreated()->json('data.id');
    $ratio = array_map(fn (int $pieces, int $i) => ['size_id' => Size::query()->create(['name' => "S{$i}"])->id, 'pieces' => $pieces], [2, 3, 4, 2, 1], range(1, 5));
    $test->putJson("/api/v1/orders/{$id}/split", ['quantity' => $total, 'colours' => $colours, 'size_ratio' => $ratio])->assertOk();

    return $id;
}

function bomLine(object $test, int $order, string $code, string $basis, string $consumption, string $wastage, string $rounding = 'none', bool $set = false, ?string $factor = null): void
{
    $material = Material::query()->create([
        'code' => $code, 'name' => $code, 'unit_id' => $test->unit, 'material_category_id' => $test->category,
        'purchase_unit_id' => $factor === null ? null : $test->unit, 'purchase_factor' => $factor,
    ]);
    Order::query()->findOrFail($order)->bomLines()->create([
        'material_id' => $material->id, 'basis' => $basis, 'consumption' => $consumption, 'wastage_percent' => $wastage, 'rounding' => $rounding, 'by_colour_set' => $set,
    ]);
}

/** @return array<string, array<string, mixed>> the planned materials by code */
function planned(object $test, int $order): array
{
    $test->patchJson("/api/v1/orders/{$order}/status", ['status' => 'confirmed'])->assertOk();
    $response = $test->putJson("/api/v1/orders/{$order}/plan", ['batch_size' => 12, 'material_need_by' => '2026-12-15', 'cutting_start' => '2026-12-20'])->assertOk();

    return collect($response->json('data.materials'))->keyBy('code')->all();
}

it('reproduces the worked example of requirements and cuts batches of one colour', function (): void {
    $id = splitOrder($this, 50000, 5);
    bomLine($this, $id, 'FABX', 'per_batch', '2', '0');
    bomLine($this, $id, 'LBL', 'per_piece', '1', '10');
    bomLine($this, $id, 'BTN', 'per_batch', '120', '10', 'purchase_unit', false, '144');
    bomLine($this, $id, 'CTN', 'per_batch', '1', '20', 'up', true);
    bomLine($this, $id, 'PIN', 'per_batch', '240', '20');

    $m = planned($this, $id);

    expect($m['FABX']['required'])->toBe('8334.0000') // 4167 batches
        ->and($m['LBL']['required'])->toBe('55000.0000')
        ->and($m['BTN']['required'])->toBe('550080.0000')
        ->and($m['BTN']['purchase_quantity'])->toBe('3820.0000')
        ->and($m['BTN']['raw'])->toBe('550044.0000')
        ->and($m['BTN']['rounding_loss'])->toBe('36.0000')
        ->and($m['CTN']['required'])->toBe('1001.0000') // 4167 / 5 colours = 833.4, plus 20 percent
        ->and($m['PIN']['required'])->toBe('1200096.0000')
        ->and($m['PIN']['inputs'][0])->toMatchArray(['basis' => 'per_batch', 'batches' => '4167.0000']);

    expect(Batch::query()->where('order_id', $id)->whereNotNull('size_id')->count())->toBe(0)
        ->and(Batch::query()->where('order_id', $id)->where('colour_id', Colour::query()->where('name', 'Colour 1')->value('id'))->count())->toBe(834);
});

it('applies each rounding rule', function (): void {
    $id = splitOrder($this, 1000, 1);
    bomLine($this, $id, 'R1', 'per_piece', '1.2345', '0'); // 1234.5
    bomLine($this, $id, 'R2', 'per_piece', '1.2345', '0', 'up');
    bomLine($this, $id, 'R3', 'per_piece', '1.2345', '0', 'nearest_100');
    bomLine($this, $id, 'R4', 'per_piece', '1.2345', '0', 'nearest_1000');
    bomLine($this, $id, 'R5', 'per_order', '5', '0', 'purchase_unit', false, '12');

    $m = planned($this, $id);

    expect(array_map(fn (array $row) => $row['required'], $m))->toBe(['R1' => '1234.5000', 'R2' => '1235.0000', 'R3' => '1200.0000', 'R4' => '1000.0000', 'R5' => '12.0000'])
        ->and($m['R5']['purchase_quantity'])->toBe('1.0000');
});
