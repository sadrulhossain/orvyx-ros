<?php

use App\Models\AuditLog;
use App\Models\Buyer;
use App\Models\Certification;
use App\Models\Colour;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Order;
use App\Models\Size;
use App\Models\Style;
use App\Models\Unit;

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

function merchandiser(): void
{
    actingAsRole('merch', ['orders.view', 'orders.create', 'orders.update', 'orders.delete', 'orders.close', 'order_plans.view', 'order_plans.update', 'styles.view', 'styles.create', 'styles.update']);
}

it('copies the style bill of materials into a new order and works out what it needs', function () {
    $f = orderFixtures();
    merchandiser();
    $certification = Certification::query()->create(['key' => 'gots', 'name' => 'GOTS'])->id;

    $id = $this->postJson('/api/v1/orders', ['number' => 'PO-1', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07', 'delivery_date' => '2027-02-01', 'certification_ids' => [$certification]])
        ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.certification_ids', [$certification])->json('data.id');

    $this->putJson("/api/v1/orders/{$id}/lines", ['lines' => [
        ['colour_id' => $f['navy'], 'size_id' => $f['m'], 'quantity' => 100],
        ['colour_id' => $f['white'], 'size_id' => $f['l'], 'quantity' => 51],
    ]])->assertOk()->assertJsonPath('data.total_quantity', 151);

    // A later style edit does not reach the order.
    $this->putJson("/api/v1/styles/{$f['style']->id}/bom", ['lines' => [['material_id' => $f['fabric'], 'consumption' => '9']]])->assertOk();

    // Requirements exist once the order is confirmed and planned.
    $this->getJson("/api/v1/orders/{$id}/plan")->assertOk()->assertJsonPath('data.plan', null)->assertJsonPath('data.materials', []);
    $dates = ['material_need_by' => '2026-12-15', 'cutting_start' => '2026-12-20'];
    $this->putJson("/api/v1/orders/{$id}/plan", $dates)->assertUnprocessable();
    $this->patchJson("/api/v1/orders/{$id}/status", ['status' => 'confirmed'])->assertOk();
    // 151 x 1.2345 x 1.035 = 192.9338325, rounded up to 4 decimals; the label only for the 100 size-M pieces.
    $this->putJson("/api/v1/orders/{$id}/plan", $dates)->assertOk()
        ->assertJsonPath('data.order.status', 'planned')
        ->assertJsonPath('data.materials.0.required', '192.9339')
        ->assertJsonPath('data.materials.1.required', '100.0000')
        // 100 navy in 9 batches, 51 white in 5.
        ->assertJsonPath('data.batch_count', 14);

    // Once planned, quantities and materials are fixed until the plan is removed.
    $this->putJson("/api/v1/orders/{$id}/bom", ['lines' => []])->assertUnprocessable();
    $this->postJson("/api/v1/orders/{$id}/bom/copy")->assertUnprocessable();
    $this->patchJson("/api/v1/orders/{$id}", ['certification_ids' => []])->assertUnprocessable();
    $this->deleteJson("/api/v1/orders/{$id}/plan")->assertOk()->assertJsonPath('data.order.status', 'confirmed')->assertJsonPath('data.batch_count', 0);

    // Taking the style's current list is an explicit act.
    $this->postJson("/api/v1/orders/{$id}/bom/copy")->assertOk()->assertJsonCount(1, 'data.bom_lines')->assertJsonPath('data.bom_lines.0.consumption', '9.0000');

    expect(AuditLog::query()->where('auditable_type', 'Order')->where('event', 'certifications_changed')->count())->toBe(1);
});

it('splits the quantity equally across colours and by the ratio of a batch', function () {
    $f = orderFixtures();
    merchandiser();
    $id = $this->postJson('/api/v1/orders', ['number' => 'PO-6', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07', 'delivery_date' => '2027-02-01'])->json('data.id');
    $split = ['quantity' => 100, 'colours' => [['colour_id' => $f['navy']], ['colour_id' => $f['white']]], 'size_ratio' => [['size_id' => $f['m'], 'pieces' => 8], ['size_id' => $f['l'], 'pieces' => 4]]];

    $this->putJson("/api/v1/orders/{$id}/split", [...$split, 'size_ratio' => [['size_id' => $f['m'], 'pieces' => 5]]])->assertUnprocessable();
    $this->putJson("/api/v1/orders/{$id}/split", $split)->assertOk()->assertJsonPath('data.total_quantity', 100)->assertJsonPath('data.lines.0.quantity', 33);
});

it('keeps the shade lot of a batch and will not plan over it', function () {
    $f = orderFixtures();
    merchandiser();
    $order = ['buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07', 'delivery_date' => '2027-02-01'];
    $dates = ['material_need_by' => '2026-12-15', 'cutting_start' => '2026-12-20'];
    $id = $this->postJson('/api/v1/orders', [...$order, 'number' => 'PO-2'])->json('data.id');
    $this->putJson("/api/v1/orders/{$id}/lines", ['lines' => [['colour_id' => $f['navy'], 'size_id' => $f['m'], 'quantity' => 120]]])->assertOk();
    $this->patchJson("/api/v1/orders/{$id}/status", ['status' => 'confirmed'])->assertOk();
    $this->putJson("/api/v1/orders/{$id}/plan", $dates)->assertOk()->assertJsonPath('data.batch_count', 10);

    $batch = $this->getJson("/api/v1/orders/{$id}/plan/batches")->assertOk()->assertJsonPath('data.0.size', null)->json('data.0.id');
    $this->patchJson("/api/v1/orders/{$id}/plan/batches/{$batch}", ['shade_lot' => 'A-1'])->assertOk()->assertJsonPath('data.0.shade_lot', 'A-1');
    $this->putJson("/api/v1/orders/{$id}/plan", $dates)->assertUnprocessable();

    // A batch of another order is not found under this one.
    $other = $this->postJson('/api/v1/orders', [...$order, 'number' => 'PO-3'])->json('data.id');
    $this->patchJson("/api/v1/orders/{$other}/plan/batches/{$batch}", ['shade_lot' => 'B'])->assertNotFound();
});

it('follows the status flow and locks a finished order', function () {
    $f = orderFixtures();
    merchandiser();
    $order = ['number' => 'PO-4', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07', 'delivery_date' => '2027-02-01'];
    $id = $this->postJson('/api/v1/orders', $order)->json('data.id');
    $url = "/api/v1/orders/{$id}";

    $this->postJson('/api/v1/orders', [...$order, 'number' => 'po-4'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['number']]]);
    $this->patchJson($url, ['delivery_date' => '2026-01-01'])->assertUnprocessable();
    $this->patchJson("{$url}/status", ['status' => 'confirmed'])->assertUnprocessable();
    $this->putJson("{$url}/lines", ['lines' => [['colour_id' => $f['navy'], 'size_id' => $f['m'], 'quantity' => 10]]])->assertOk();
    $this->patchJson("{$url}/status", ['status' => 'closed'])->assertUnprocessable();
    $this->patchJson("{$url}/status", ['status' => 'confirmed'])->assertOk()->assertJsonPath('data.next_statuses', ['closed', 'cancelled']);
    $this->putJson("{$url}/lines", ['lines' => []])->assertUnprocessable();
    $this->deleteJson($url)->assertUnprocessable();
    $this->patchJson("{$url}/status", ['status' => 'closed'])->assertOk();
    $this->patchJson($url, ['notes' => 'late'])->assertUnprocessable();
    $this->putJson("{$url}/lines", ['lines' => []])->assertUnprocessable();
    $this->putJson("{$url}/plan", ['material_need_by' => '2027-01-01', 'cutting_start' => '2027-01-02'])->assertUnprocessable();
});

it('refuses a material listed twice for the same colour and size', function () {
    $f = orderFixtures();
    merchandiser();
    $line = ['material_id' => $f['fabric'], 'consumption' => '1'];

    $this->putJson("/api/v1/styles/{$f['style']->id}/bom", ['lines' => [$line, $line]])->assertUnprocessable();
    $this->putJson("/api/v1/styles/{$f['style']->id}/bom", ['lines' => [$line, [...$line, 'colour_id' => $f['navy']]]])->assertOk()->assertJsonCount(2, 'data.bom_lines');
});

it('guards orders, plans and styles by permission', function () {
    $f = orderFixtures();
    $order = new Order(['number' => 'PO-5', 'buyer_id' => $f['buyer'], 'style_id' => $f['style']->id, 'order_date' => '2026-12-07', 'delivery_date' => '2027-02-01']);
    $order->save();
    $this->getJson('/api/v1/orders')->assertUnauthorized();

    actingAsRole('reader', ['orders.view']);
    $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/orders/{$order->id}/plan")->assertForbidden();
    $this->putJson("/api/v1/orders/{$order->id}/lines", ['lines' => []])->assertForbidden();
    $this->patchJson("/api/v1/orders/{$order->id}/status", ['status' => 'cancelled'])->assertForbidden();
    $this->deleteJson("/api/v1/orders/{$order->id}/plan")->assertForbidden();
    $this->putJson("/api/v1/styles/{$f['style']->id}/bom", ['lines' => []])->assertForbidden();
});
