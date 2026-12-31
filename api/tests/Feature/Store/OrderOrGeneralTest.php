<?php

use App\Models\Buyer;
use App\Models\Location;
use App\Models\Lot;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Order;
use App\Models\Style;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);

    $unit = Unit::query()->firstOrCreate(['code' => 'm'], ['name' => 'Metre']);
    $fabric = MaterialCategory::query()->create(['name' => 'Test fabric', 'division' => 'fabric']);
    $this->material = Material::query()->create(['code' => 'FAB-1', 'name' => 'Jersey', 'material_category_id' => $fabric->id, 'unit_id' => $unit->id]);
    $this->location = Location::query()->create(['code' => 'F-01', 'name' => 'Rack 1', 'division' => 'fabric']);
    $this->buyer = Buyer::query()->create(['code' => 'BUY-1', 'name' => 'Buyer']);
    $style = Style::query()->create(['code' => 'ST-1', 'name' => 'Tee', 'buyer_id' => $this->buyer->id]);
    $this->order = Order::query()->create(['number' => 'O-1', 'buyer_id' => $this->buyer->id, 'style_id' => $style->id, 'order_date' => '2026-12-01']);
    $this->supplier = Supplier::query()->create(['code' => 'SUP-1', 'name' => 'Mill']);

    $user = User::factory()->create();
    $user->assignRole((string) config('access.superadmin_role'));
    $this->actingAs($user, 'api');

    $this->import = fn (string $order) => $this->post('/api/v1/stock/import', ['file' => UploadedFile::fake()->createWithContent(
        'opening.csv',
        "material,location,quantity,unit_price,date,ownership,order,shade_lot,certification,certificate_number\nFAB-1,F-01,10,1,2026-12-01,,{$order},,,",
    )], ['Accept' => 'application/json']);
});

it('refuses a requisition that names neither an order nor general stock, or both', function (): void {
    foreach ([[], ['order_id' => null], ['general' => true, 'order_id' => $this->order->id]] as $choice) {
        $this->postJson('/api/v1/requisitions', $choice)->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['order_id']]]);
    }

    $this->postJson('/api/v1/requisitions', ['general' => true])->assertCreated()->assertJsonPath('data.order', null);
    $this->postJson('/api/v1/requisitions', ['order_id' => $this->order->id])->assertCreated()->assertJsonPath('data.order', 'O-1');
});

it('keeps the choice on a change that does not send one, and refuses a blank one', function (): void {
    $id = $this->postJson('/api/v1/issue-requests', ['destination_type' => 'office', 'destination' => 'Admin', 'order_id' => $this->order->id])->assertCreated()->json('data.id');

    $this->patchJson("/api/v1/issue-requests/{$id}", ['note' => 'Soon'])->assertOk()->assertJsonPath('data.order', 'O-1');
    $this->patchJson("/api/v1/issue-requests/{$id}", ['order_id' => null])->assertUnprocessable();
    $this->patchJson("/api/v1/issue-requests/{$id}", ['general' => true])->assertOk()->assertJsonPath('data.order', null);
});

it('wants the choice on a purchase order and a store receipt', function (): void {
    $this->postJson('/api/v1/purchase-orders', ['supplier_id' => $this->supplier->id, 'order_date' => '2026-12-07'])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['order_id']]]);
    $this->postJson('/api/v1/store-receipts', [])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['order_id']]]);
});

it('carries the order of free-issue goods into stock', function (): void {
    $body = ['buyer_id' => $this->buyer->id, 'received_date' => '2026-12-07', 'lines' => [['material_id' => $this->material->id, 'location_id' => $this->location->id, 'quantity' => '7']]];
    $this->postJson('/api/v1/deliveries', $body)->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['order_id']]]);

    $id = $this->postJson('/api/v1/deliveries', [...$body, 'order_id' => $this->order->id])->assertCreated()->assertJsonPath('data.order', 'O-1')->json('data.id');
    // The checker may not be the approver, so another superadmin approves.
    $approver = User::factory()->create();
    $approver->assignRole((string) config('access.superadmin_role'));
    $this->actingAs($approver, 'api')->patchJson("/api/v1/deliveries/{$id}/status", ['status' => 'approved'])->assertOk();

    expect(Lot::query()->firstOrFail()->order_id)->toBe($this->order->id);
});

it('wants an order number or GENERAL in every opening stock row', function (): void {
    ($this->import)('')->assertUnprocessable();
    ($this->import)('O-9')->assertUnprocessable();
    ($this->import)('general')->assertOk();

    expect(Lot::query()->firstOrFail()->order_id)->toBeNull();
});

it('loads opening stock against an order', function (): void {
    ($this->import)('O-1')->assertOk();

    expect(Lot::query()->firstOrFail()->order_id)->toBe($this->order->id);
});
