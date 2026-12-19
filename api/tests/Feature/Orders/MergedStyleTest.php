<?php

use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Unit;

// The garment details and bill of materials rules of a style.

beforeEach(function (): void {
    $this->seed();
    actingAsRole('admin');
});

it('keeps the garment details and checks the fibre shares', function (): void {
    $body = ['code' => 'ST-9', 'name' => 'Shirt', 'garment_type' => array_key_first(config('process_templates.defaults')), 'buttons_front' => 7];

    $this->postJson('/api/v1/styles', [...$body, 'fabric_composition' => [['fibre' => 'Cotton', 'percent' => 60]]])->assertUnprocessable();
    $this->postJson('/api/v1/styles', [...$body, 'garment_type' => 'spacesuit'])->assertUnprocessable();
    $this->postJson('/api/v1/styles', [...$body, 'fabric_composition' => [['fibre' => 'Cotton', 'percent' => 60], ['fibre' => 'Polyester', 'percent' => 40]]])
        ->assertCreated()->assertJsonPath('data.buttons_front', 7)->assertJsonPath('data.fabric_composition.1.fibre', 'Polyester');
});

it('saves how a material is counted and rounded on a style', function (): void {
    $category = MaterialCategory::query()->create(['name' => 'Cartons', 'division' => 'packing']);
    $material = Material::query()->create(['code' => 'CTN', 'name' => 'Carton', 'material_category_id' => $category->id, 'unit_id' => Unit::query()->where('code', 'pcs')->sole()->id]);
    $style = $this->postJson('/api/v1/styles', ['code' => 'ST-8', 'name' => 'Tee'])->assertCreated()->json('data.id');
    $line = ['material_id' => $material->id, 'consumption' => '1', 'basis' => 'per_batch', 'rounding' => 'nearest_100', 'by_colour_set' => true];

    $this->putJson("/api/v1/styles/{$style}/bom", ['lines' => [[...$line, 'basis' => 'per_dozen']]])->assertUnprocessable();
    $this->putJson("/api/v1/styles/{$style}/bom", ['lines' => [$line]])->assertOk()
        ->assertJsonPath('data.bom_lines.0.basis', 'per_batch')
        ->assertJsonPath('data.bom_lines.0.rounding', 'nearest_100')
        ->assertJsonPath('data.bom_lines.0.by_colour_set', true);
});
