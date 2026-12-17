<?php

use App\Models\Colour;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Size;
use App\Models\Unit;

// The master data the store and production planning share.

beforeEach(function (): void {
    $this->seed();
    actingAsRole('admin');
});

it('gives a size, colour and category its name as code when none is typed', function (): void {
    expect(Size::query()->create(['name' => 'XL'])->code)->toBe('XL')
        ->and(Colour::query()->create(['name' => 'Navy', 'code' => 'NVY'])->code)->toBe('NVY')
        ->and(MaterialCategory::query()->create(['name' => 'Shirting', 'division' => 'fabric'])->code)->toBe('Shirting');
});

it('keeps a purchase unit and its factor together', function (): void {
    $category = MaterialCategory::query()->create(['name' => 'Buttons', 'division' => 'trims']);
    $pieces = Unit::query()->where('code', 'pcs')->sole();
    $gross = Unit::query()->where('code', 'grs')->sole();
    $body = ['code' => 'BTN-1', 'name' => 'Button', 'material_category_id' => $category->id, 'unit_id' => $pieces->id, 'wastage_percent' => 10];

    $this->postJson('/api/v1/materials', [...$body, 'purchase_factor' => 144])->assertUnprocessable();
    $this->postJson('/api/v1/materials', [...$body, 'purchase_unit_id' => $gross->id, 'purchase_factor' => 144])
        ->assertCreated()
        ->assertJsonPath('data.purchase_unit', 'grs')
        ->assertJsonPath('data.purchase_factor', '144.0000')
        ->assertJsonPath('data.wastage_percent', '10.00');

    expect(Material::query()->where('code', 'BTN-1')->sole()->purchaseUnit->code)->toBe('grs');
});
