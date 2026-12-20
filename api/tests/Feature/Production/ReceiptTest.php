<?php

use App\Models\Batch;
use App\Models\IssueLine;
use App\Models\Location;
use App\Models\Order;
use App\Models\StoreReturn;
use App\Support\BatchCoverage;
use App\Support\Stock;
use App\Support\Store;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->f = floorFixtures();
    actingAsRole('planner', orderPermissions());
    // 30 red M + 13 red XL + 7 blue XL = 50 shirts, 20 of them XL.
    $this->order = floorOrder($this, $this->f, [[$this->f['red'], $this->f['m'], 30], [$this->f['red'], $this->f['xl'], 13], [$this->f['blue'], $this->f['xl'], 7]]);
    $this->patchJson("/api/v1/orders/{$this->order}/status", ['status' => 'confirmed'])->assertOk();
    $this->dates = ['batch_size' => 12, 'material_need_by' => '2026-12-15', 'cutting_start' => '2026-12-20'];
});

it('computes requirements with wastage and cuts batches by colour', function () {
    $response = $this->putJson("/api/v1/orders/{$this->order}/plan", $this->dates)->assertOk()
        ->assertJsonPath('data.order.status', 'planned')
        // Red 43 pieces in 4 batches, blue 7 in 1.
        ->assertJsonPath('data.batch_count', 5);

    $materials = collect($response->json('data.materials'))->keyBy('code');
    expect($materials['FAB']['required'])->toBe('78.0000') // 50 x 1.5 x 1.04
        ->and($materials['BTN']['required'])->toBe('20.0000')
        ->and(Batch::orderBy('number')->pluck('quantity')->all())->toBe([12, 12, 12, 7, 7]);

    $this->getJson("/api/v1/orders/{$this->order}/plan/batches")->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('data.0.size', null);

    // Planning again rebuilds, never duplicates.
    $this->putJson("/api/v1/orders/{$this->order}/plan", [...$this->dates, 'batch_size' => 50])->assertOk()->assertJsonPath('data.batch_count', 2);
});

it('rejects key dates out of order or after delivery', function () {
    $this->putJson("/api/v1/orders/{$this->order}/plan", [...$this->dates, 'cutting_start' => '2026-12-10'])->assertUnprocessable();
    $this->putJson("/api/v1/orders/{$this->order}/plan", [...$this->dates, 'finishing_start' => '2027-04-01'])->assertUnprocessable();
});

/** Issue $quantity of a material to the order, optionally returning part of it. Returns the issue id. */
function issueToOrder(object $t, int $material, string $quantity, ?int $batch = null, string $returned = '0'): int
{
    $location = Location::query()->firstOrCreate(['code' => 'F-01'], ['name' => 'Rack', 'division' => 'fabric']);
    $lot = Store::openingStock(['material_id' => $material, 'received_date' => '2026-12-01'], $location->id, $quantity);
    $request = DB::table('issue_requests')->insertGetId([
        'number' => 'ISR-'.uniqid(), 'order_id' => $t->order, 'batch_id' => $batch, 'destination_type' => 'section', 'destination' => 'Cutting',
        'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $issue = DB::table('issues')->insertGetId([
        'number' => 'ISS-'.uniqid(), 'issue_request_id' => $request, 'order_id' => $t->order, 'batch_id' => $batch, 'destination_type' => 'section',
        'destination' => 'Cutting', 'issued_date' => '2026-12-10', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $line = DB::table('issue_lines')->insertGetId(['issue_id' => $issue, 'lot_id' => $lot->id, 'location_id' => $location->id, 'quantity' => $quantity, 'created_at' => now(), 'updated_at' => now()]);

    Stock::post('issue', $lot, $location->id, $quantity, '2026-12-10', IssueLine::query()->findOrFail($line), $t->order);

    if ($returned !== '0') {
        $return = StoreReturn::query()->create(['number' => 'RET-'.uniqid(), 'issue_line_id' => $line, 'location_id' => $location->id, 'quantity' => $returned, 'returned_date' => '2026-12-11']);
        Stock::post('return', $lot, $location->id, $returned, '2026-12-11', $return, $t->order);
    }

    return $issue;
}

it('counts what the store issued to the order, net of returns, and lists the shortage until it is covered', function () {
    $this->putJson("/api/v1/orders/{$this->order}/plan", $this->dates)->assertOk();

    $this->getJson('/api/v1/shortages')->assertOk()->assertJsonPath('meta.total', 2);

    issueToOrder($this, $this->f['button'], '25');
    issueToOrder($this, $this->f['fabric'], '50.5');

    $this->getJson('/api/v1/shortages?search=fab')->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.shortage_quantity', '27.5000')
        ->assertJsonPath('data.0.order_number', 'PO-1');

    $this->getJson("/api/v1/orders/{$this->order}/receipts")->assertOk()->assertJsonCount(2, 'data.issues');

    // A return puts material back into the shortage: 27.5 issued, 2.5 returned, 25 of the missing 27.5 covered.
    issueToOrder($this, $this->f['fabric'], '27.5', returned: '2.5');
    $this->getJson('/api/v1/shortages')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.shortage_quantity', '2.5000');
});

it('has no way to type material received any more', function () {
    $this->postJson("/api/v1/orders/{$this->order}/receipts", [])->assertStatus(405);
});

it('takes an issue against a batch of the same order only', function () {
    $this->putJson("/api/v1/orders/{$this->order}/plan", $this->dates)->assertOk();
    actingAsRole('planner', [...orderPermissions(), 'issue_requests.create']);
    $batch = Batch::query()->orderBy('number')->firstOrFail();
    $other = floorOrder($this, $this->f, [[$this->f['red'], $this->f['m'], 12]], 'PO-2');

    $make = fn (int $order, ?int $batchId) => $this->postJson('/api/v1/issue-requests', ['destination_type' => 'section', 'destination' => 'Cutting', 'order_id' => $order, 'batch_id' => $batchId]);
    $make($this->order, $batch->id)->assertCreated()->assertJsonPath('data.batch_id', $batch->id);
    $make($other, $batch->id)->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['batch_id']]]);
});

it('keeps the material an issue names', function () {
    issueToOrder($this, $this->f['fabric'], '5');
    actingAsRole('planner', [...orderPermissions(), 'materials.delete']);
    // Last: the refusal by the database ends the test transaction.
    DB::table('order_bom_lines')->delete();
    DB::table('style_bom_lines')->delete();
    $this->deleteJson("/api/v1/materials/{$this->f['fabric']}")->assertStatus(409);
});

it('shows which batches the free stock covers, the limiting material and the shortfall', function () {
    $this->putJson("/api/v1/orders/{$this->order}/plan", $this->dates)->assertOk();
    $location = Location::query()->firstOrCreate(['code' => 'F-01'], ['name' => 'Rack', 'division' => 'fabric']);
    Store::openingStock(['material_id' => $this->f['fabric'], 'received_date' => '2026-12-01'], $location->id, '40');
    Store::openingStock(['material_id' => $this->f['button'], 'received_date' => '2026-12-01'], $location->id, '20');

    // 78 m of fabric over 50 pieces: 18.72 for a batch of 12 and 10.92 for a batch of 7. Buttons: 4.8 and 2.8.
    $data = $this->getJson("/api/v1/orders/{$this->order}/plan/batch-coverage")->assertOk()->json('data');
    $batches = collect($data['batches']);

    expect($batches->pluck('covered')->all())->toBe([true, true, false, false, false])
        ->and($batches[2]['limiting_material'])->toBe('FAB')
        ->and($batches[2]['shortfall'])->toBe('16.1600')
        ->and(collect($batches[0]['materials'])->firstWhere('code', 'FAB')['need'])->toBe('18.7200')
        ->and(collect($batches[0]['materials'])->firstWhere('code', 'FAB')['covered'])->toBe('18.7200')
        ->and(collect($data['materials'])->firstWhere('code', 'FAB')['free_stock'])->toBe('40.0000')
        ->and(collect($data['materials'])->firstWhere('code', 'FAB')['order_by'])->toBe('2026-12-15');

    // The batches' needs add up to the plan: no rounding is lost between them.
    $sum = $batches->flatMap(fn ($b) => $b['materials'])->where('code', 'FAB')->sum(fn ($m) => (float) $m['need']);
    expect(round($sum, 4))->toBe(78.0);
});

it('takes an issue to a batch off its remaining draw and off the stock by the same quantity', function () {
    $this->putJson("/api/v1/orders/{$this->order}/plan", $this->dates)->assertOk();
    $location = Location::query()->firstOrCreate(['code' => 'F-01'], ['name' => 'Rack', 'division' => 'fabric']);
    Store::openingStock(['material_id' => $this->f['fabric'], 'received_date' => '2026-12-01'], $location->id, '40');
    $batch = Batch::query()->orderBy('number')->firstOrFail();

    issueToOrder($this, $this->f['fabric'], '10', $batch->id, returned: '2');

    // 10 issued, 2 returned: 8 drawn, so 10.72 of the 18.72 is left, and the ledger shows the same 8 out.
    $order = Order::query()->findOrFail($this->order);
    expect(BatchCoverage::remainingDraw($order, $batch->id)[$this->f['fabric']])->toBe('10.7200');
    $first = collect($this->getJson("/api/v1/orders/{$this->order}/plan/batch-coverage")->json('data.batches.0.materials'))->firstWhere('code', 'FAB');
    expect($first['issued'])->toBe('8.0000')->and($first['remaining'])->toBe('10.7200')
        ->and((string) DB::table('stock_entries')->where('material_id', $this->f['fabric'])->whereIn('type', ['issue', 'return'])->sum('quantity'))->toBe('-8.0000');
});
