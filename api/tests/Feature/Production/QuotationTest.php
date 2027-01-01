<?php

use App\Models\Order;
use App\Models\Quotation;
use Database\Seeders\OrderModuleSeeder;
use Illuminate\Support\Facades\DB;

const QUOTE_PERMISSIONS = ['quotations.view', 'quotations.create', 'quotations.update', 'quotations.delete', 'orders.view', 'orders.create', 'orders.update'];

beforeEach(function () {
    $this->f = floorFixtures();
});

it('requires authentication and permission', function () {
    $this->getJson('/api/v1/quotations')->assertUnauthorized();
    $this->postJson('/api/v1/quotations', [])->assertUnauthorized();

    actingAsRole('nobody');
    $this->getJson('/api/v1/quotations')->assertForbidden();
    $this->postJson('/api/v1/quotations', [])->assertForbidden();
});

it('starts from the style bill of materials, per batch and unpriced', function () {
    actingAsRole('merchandiser', QUOTE_PERMISSIONS);
    $id = newQuotation($this);
    $data = $this->getJson("/api/v1/quotations/{$id}")->assertOk()->json('data');

    expect($data['goods'][0])->toMatchArray(['material_id' => $this->f['fabric'], 'quantity' => '18.7200', 'unit_price' => '0.0000'])
        ->and($data['lumps'])->toHaveCount(5)
        ->and($data['costs'])->toHaveCount(7)
        ->and($data['batches'])->toBe(4167)
        ->and($data['lines_needed'])->toBe('5.21')
        ->and($data['capacity'])->toBe(48000);
});

it('prices the worked example to the cent, in taka and rounded', function () {
    actingAsRole('merchandiser', QUOTE_PERMISSIONS);
    $id = newQuotation($this);
    $data = $this->putJson("/api/v1/quotations/{$id}/sheet", exampleSheet($this))->assertOk()->json('data');

    expect($data['totals'])->toMatchArray([
        'goods' => '36.5000', 'manufacturing' => '4.5500', 'profit' => '9.4000', 'batch_price' => '50.4500',
        'unit_price' => '4.2042', 'quoted_unit_price' => '4.3000', 'quoted_batch_price' => '51.6000', 'order_value' => '215000.0000',
    ])->and($data['totals_bdt'])->toMatchArray(['batch_price' => '6205.3500', 'quoted_unit_price' => '528.9000'])
        ->and(array_sum(array_column($data['breakdown'], 'quantity')))->toBe(50000);

    // Profit as a percent of goods and manufacturing, and a price already on the step stays there.
    $this->putJson("/api/v1/quotations/{$id}/sheet", exampleSheet($this, ['profit_amount' => null, 'profit_percent' => '10']))
        ->assertOk()->assertJsonPath('data.totals.profit', '4.1050')->assertJsonPath('data.totals.batch_price', '45.1550');
    $this->putJson("/api/v1/quotations/{$id}/sheet", exampleSheet($this, ['profit_amount' => '7.15']))
        ->assertOk()->assertJsonPath('data.totals.batch_price', '48.2000')->assertJsonPath('data.totals.quoted_unit_price', '4.1000');
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('merchandiser', QUOTE_PERMISSIONS);
    $this->postJson('/api/v1/quotations', ['number' => ''])->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['number', 'style_id', 'order_quantity', 'production_days', 'exchange_rate']]]);

    $id = newQuotation($this);
    $this->putJson("/api/v1/quotations/{$id}/sheet", exampleSheet($this, ['profit_percent' => '5', 'size_ratio' => [['size_id' => $this->f['m'], 'pieces' => 5]], 'colours' => [['colour_id' => $this->f['red'], 'quantity' => 10]]]))
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['profit_amount', 'size_ratio', 'colours']]]);
});

it('keeps the cost heads as defaults of the next quotation', function () {
    actingAsRole('merchandiser', QUOTE_PERMISSIONS);
    $id = newQuotation($this);
    $this->putJson("/api/v1/quotations/{$id}/sheet", exampleSheet($this))->assertOk();
    $this->putJson("/api/v1/quotations/{$id}/cost-defaults")->assertNoContent();

    $next = newQuotation($this, ['number' => 'Q-2']);
    $this->getJson("/api/v1/quotations/{$next}")->assertOk()->assertJsonPath('data.totals.manufacturing', '4.5500');
});

it('becomes an order with the price and production days fixed', function () {
    actingAsRole('merchandiser', QUOTE_PERMISSIONS);
    $id = newQuotation($this);
    $order = ['number' => 'PO-Q', 'order_date' => '2026-12-16', 'delivery_date' => '2027-03-01'];
    $this->postJson("/api/v1/quotations/{$id}/confirm", $order)->assertUnprocessable();
    $this->putJson("/api/v1/quotations/{$id}/sheet", exampleSheet($this))->assertOk();

    $this->postJson("/api/v1/quotations/{$id}/confirm", $order)->assertOk()->assertJsonPath('data.status', 'confirmed')->assertJsonPath('data.order_number', 'PO-Q');
    $orderId = Quotation::findOrFail($id)->order_id;

    $this->getJson("/api/v1/orders/{$orderId}")->assertOk()
        ->assertJsonPath('data.status', 'confirmed')->assertJsonPath('data.quantity', 50000)->assertJsonPath('data.currency', 'USD')
        ->assertJsonPath('data.unit_price', '4.3000')->assertJsonPath('data.production_days', 15);
    expect(Order::findOrFail($orderId)->bomLines()->count())->toBe(2);

    // Neither the order's price basis nor the quotation can change afterwards.
    $this->patchJson("/api/v1/orders/{$orderId}", ['unit_price' => '1', 'production_days' => 1])->assertOk()->assertJsonPath('data.production_days', 15)->assertJsonPath('data.unit_price', '4.3000');
    $this->patchJson("/api/v1/orders/{$orderId}", ['exchange_rate' => '100'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['currency']]]);
    $this->patchJson("/api/v1/quotations/{$id}", ['order_quantity' => 1])->assertUnprocessable();
    $this->putJson("/api/v1/quotations/{$id}/sheet", exampleSheet($this))->assertUnprocessable();
    $this->deleteJson("/api/v1/quotations/{$id}")->assertUnprocessable();
});

it('seeds its menu entry idempotently', function () {
    $this->seed(OrderModuleSeeder::class);
    $this->seed(OrderModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'quotations.view')->count())->toBe(1);
});

it('keeps a typed unit price and works the profit out from it', function () {
    actingAsRole('merchandiser', QUOTE_PERMISSIONS);
    $id = newQuotation($this);
    $url = "/api/v1/quotations/{$id}/sheet";
    $typed = exampleSheet($this, ['profit_amount' => null, 'unit_price' => '9.75']);

    $data = $this->putJson($url, $typed)->assertOk()->json('data');
    $totals = $data['totals'];

    expect($data['final_unit_price'])->toBe('9.7500')
        ->and($totals['quoted_unit_price'])->toBe('9.7500')
        ->and($totals['batch_price'])->toBe('117.0000')
        ->and((float) $totals['profit'])->toBe(117 - (float) $totals['goods'] - (float) $totals['manufacturing']);

    $this->putJson($url, [...$typed, 'profit_percent' => '5'])->assertUnprocessable()->assertJsonPath('error.details.unit_price.0', fn ($message) => $message !== null);

    $confirmed = $this->postJson("/api/v1/quotations/{$id}/confirm", ['number' => 'ORD-PRICE', 'order_date' => '2027-01-01', 'delivery_date' => '2027-02-01'])->assertOk()->json('data');

    expect($confirmed['final_unit_price'])->toBeNull()
        ->and($confirmed['profit_amount'])->toBe($totals['profit'])
        ->and($confirmed['totals']['profit'])->toBe($totals['profit'])
        ->and(Order::query()->where('number', 'ORD-PRICE')->value('unit_price'))->toBe(97500);
});
