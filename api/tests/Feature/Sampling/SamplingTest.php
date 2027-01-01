<?php

use App\Enums\LcStatus;
use App\Models\AuditLog;
use App\Models\ColourRound;
use App\Models\LetterOfCredit;
use App\Models\Location;
use App\Models\Lot;
use App\Models\MaterialSample;
use App\Models\Order;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Support\Alerts;
use App\Support\Cutting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->f = orderFixtures();
    $this->boss = function (): User {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate((string) config('access.superadmin_role'), 'api'));
        $this->actingAs($user, 'api');

        return $user;
    };
    ($this->boss)();

    $this->order = $this->postJson('/api/v1/orders', ['number' => 'SMP-1', 'buyer_id' => $this->f['buyer'], 'style_id' => $this->f['style']->id, 'order_date' => '2026-12-07', 'delivery_date' => '2027-02-01'])
        ->assertCreated()->json('data.id');
    $this->putJson("/api/v1/orders/{$this->order}/lines", ['lines' => [
        ['colour_id' => $this->f['navy'], 'size_id' => $this->f['m'], 'quantity' => 100],
        ['colour_id' => $this->f['white'], 'size_id' => $this->f['l'], 'quantity' => 50],
    ]])->assertOk();
    $this->url = "/api/v1/sampling/orders/{$this->order}";

    $this->approve = function (int $colour): void {
        $this->postJson("{$this->url}/colour-rounds", ['material_id' => $this->f['fabric'], 'colour_id' => $colour, 'sent_date' => '2026-12-08', 'reference' => 'AWB-1'])->assertOk();
        $round = ColourRound::query()->latest('id')->firstOrFail();
        $this->patchJson("/api/v1/sampling/colour-rounds/{$round->id}", ['status' => 'approved', 'decided_date' => '2026-12-10'])->assertOk();
    };
});

it('requires authentication, permission and both editions', function () {
    auth()->forgetGuards();
    $this->getJson('/api/v1/sampling')->assertUnauthorized();

    actingAsRole('nobody');
    $this->getJson('/api/v1/sampling')->assertForbidden();
    $this->postJson("{$this->url}/offers", [])->assertForbidden();

    ($this->boss)();
    config(['licence.enabled.inventory' => false]);
    $this->getJson('/api/v1/sampling')->assertNotFound();
    // Production alone keeps the manual approval record.
    $this->putJson("/api/v1/orders/{$this->order}/approval", ['approval_date' => '2026-12-08', 'approval_reference' => 'Mail', 'approved_by' => 'Buyer'])->assertOk();
});

it('refuses a purchase order for an unapproved colour and accepts it after approval', function () {
    $supplier = Supplier::query()->create(['code' => 'S1', 'name' => 'Mills'])->id;
    $purchase = $this->postJson('/api/v1/purchase-orders', ['supplier_id' => $supplier, 'order_date' => '2026-12-07', 'order_id' => $this->order])->assertCreated()->json('data.id');
    $line = fn (?int $colour) => ['lines' => [['material_id' => $this->f['fabric'], 'colour_id' => $colour, 'quantity' => '10', 'unit_price' => 10000]]];

    $this->putJson("/api/v1/purchase-orders/{$purchase}/lines", $line($this->f['navy']))->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['lines.0.material_id']]]);
    ($this->approve)($this->f['navy']);
    $this->putJson("/api/v1/purchase-orders/{$purchase}/lines", $line($this->f['navy']))->assertOk();
    // A line without a colour stands for all of them, and white is not approved yet.
    $this->putJson("/api/v1/purchase-orders/{$purchase}/lines", $line(null))->assertUnprocessable();
    ($this->approve)($this->f['white']);
    $this->putJson("/api/v1/purchase-orders/{$purchase}/lines", $line(null))->assertOk();
    $this->patchJson("/api/v1/purchase-orders/{$purchase}/status", ['status' => 'submitted'])->assertOk();
});

it('keeps every round of a colour with who recorded it', function () {
    $body = ['material_id' => $this->f['fabric'], 'colour_id' => $this->f['navy'], 'sent_date' => '2026-12-08', 'reference' => 'AWB-1'];
    $this->postJson("{$this->url}/colour-rounds", $body)->assertOk();
    $this->postJson("{$this->url}/colour-rounds", $body)->assertUnprocessable();
    $first = ColourRound::query()->firstOrFail();
    $this->patchJson("/api/v1/sampling/colour-rounds/{$first->id}", ['status' => 'returned', 'decided_date' => '2026-12-09'])->assertUnprocessable();
    $this->patchJson("/api/v1/sampling/colour-rounds/{$first->id}", ['status' => 'returned', 'decided_date' => '2026-12-09', 'comments' => 'Too dark'])->assertOk();
    ($this->approve)($this->f['navy']);

    $rounds = $this->getJson($this->url)->assertOk()->json('data.goods.0.colours.0.rounds');
    expect(array_column($rounds, 'status'))->toBe(['returned', 'approved'])
        ->and($rounds[0]['comments'])->toBe('Too dark')
        ->and($rounds[0]['recorded_by'])->not->toBeNull()
        ->and(AuditLog::query()->where('auditable_type', 'ColourRound')->count())->toBe(4);
});

it('marks which supplier sample the buyer approved', function () {
    $unit = Unit::query()->firstOrFail()->id;
    $ids = [];
    foreach (['A', 'B'] as $code) {
        $supplier = Supplier::query()->create(['code' => $code, 'name' => "Mill {$code}"])->id;
        $this->postJson("{$this->url}/material-samples", ['material_id' => $this->f['fabric'], 'colour_id' => $this->f['navy'], 'supplier_id' => $supplier, 'quantity' => '5', 'unit_id' => $unit, 'requested_date' => '2026-12-07'])->assertOk();
        $ids[$code] = MaterialSample::query()->latest('id')->value('id');
    }
    $this->postJson("{$this->url}/colour-rounds", ['material_id' => $this->f['fabric'], 'colour_id' => $this->f['navy'], 'sent_date' => '2026-12-08', 'reference' => 'AWB-1'])->assertOk();
    $round = '/api/v1/sampling/colour-rounds/'.ColourRound::query()->firstOrFail()->id;
    $approve = ['status' => 'approved', 'decided_date' => '2026-12-10'];
    $this->patchJson("{$round}/sample", ['material_sample_id' => $ids['A']])->assertUnprocessable();
    $this->patchJson("/api/v1/sampling/material-samples/{$ids['A']}", ['received_date' => '2026-12-08'])->assertOk();

    // A sample that has arrived must be named, and one that has not cannot be.
    $this->patchJson($round, $approve)->assertUnprocessable();
    $this->patchJson($round, $approve + ['material_sample_id' => $ids['B']])->assertUnprocessable();
    $this->patchJson($round, $approve + ['material_sample_id' => $ids['A']])->assertOk()->assertJsonPath('data.goods.0.colours.0.requests.0.approved', true);

    $this->patchJson("/api/v1/sampling/material-samples/{$ids['B']}", ['received_date' => '2026-12-09'])->assertOk();
    $this->patchJson("{$round}/sample", ['material_sample_id' => $ids['B']])->assertOk()
        ->assertJsonPath('data.goods.0.colours.0.requests.0.approved', false)->assertJsonPath('data.goods.0.colours.0.requests.1.approved', true);
});

it('warns once when a letter of credit reaches the set number of days', function () {
    $this->travelTo('2026-12-10 10:00:00');
    $open = fn (string $number, string $deadline) => $this->postJson("{$this->url}/credits", ['number' => $number, 'bank' => 'Sample Bank', 'amount' => '1000', 'currency' => 'USD', 'exchange_rate' => '120', 'shipment_deadline' => $deadline, 'imported' => true])->assertOk();
    $open('LC-DUE', '2026-12-17');
    $open('LC-LATER', '2026-12-18');

    $this->getJson('/api/v1/sampling')->assertOk()->assertJsonCount(1, 'data.credits')->assertJsonPath('data.credits.0.number', 'LC-DUE');
    app(Alerts::class)->send();
    app(Alerts::class)->send();
    expect(DB::table('alerts_sent')->where('key', 'like', 'lc:%')->distinct()->count('key'))->toBe(1)
        ->and(DB::table('alerts_sent')->where('key', 'like', 'lc:%')->count())->toBe(User::query()->get()->filter->can('sampling.lc')->count());

    // Forward only, a port for imports, and a check-in to call it received.
    $credit = LetterOfCredit::query()->where('number', 'LC-DUE')->firstOrFail();
    $change = fn (array $body) => $this->patchJson("/api/v1/sampling/credits/{$credit->id}", $body + ['currency' => 'USD', 'exchange_rate' => '120']);
    $change(['status' => LcStatus::ArrivedAtPort->value])->assertUnprocessable();
    $change(['status' => LcStatus::ArrivedAtPort->value, 'arrival_port' => 'Chattogram'])->assertOk();
    $change(['status' => LcStatus::Opened->value])->assertUnprocessable();
    $change(['status' => LcStatus::Received->value])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['delivery_id']]]);
});

it('takes sample fabric out of stock and runs size sample rounds to the bulk approval', function () {
    $location = Location::query()->create(['code' => 'F-01', 'name' => 'Rack', 'division' => 'fabric'])->id;
    $size = ['size_id' => $this->f['m'], 'pieces' => 2, 'requested_date' => '2026-12-12'];
    $this->postJson("{$this->url}/size-samples", $size)->assertUnprocessable();

    $delivery = $this->postJson('/api/v1/deliveries', ['buyer_id' => $this->f['buyer'], 'order_id' => $this->order, 'received_date' => '2026-12-11', 'lines' => [['material_id' => $this->f['fabric'], 'location_id' => $location, 'quantity' => '100']]])->assertCreated()->json('data.id');
    ($this->boss)();
    $this->patchJson("/api/v1/deliveries/{$delivery}/status", ['status' => 'approved'])->assertOk();

    $sample = $this->postJson("{$this->url}/size-samples", $size)->assertOk()->json('data.size_samples.0.id');
    $lot = Lot::query()->firstOrFail();
    $balance = fn () => (string) DB::scalar('select sum(quantity)::numeric(20,4) from stock_entries where lot_id = ?', [$lot->id]);

    $issue = ['lot_id' => $lot->id, 'location_id' => $location, 'quantity' => '5', 'issued_date' => '2026-12-12'];
    $this->postJson("/api/v1/sampling/size-samples/{$sample}/fabric", [...$issue, 'quantity' => '101'])->assertUnprocessable();
    $this->postJson("/api/v1/sampling/size-samples/{$sample}/fabric", $issue)->assertOk()->assertJsonPath('data.size_samples.0.sample_use.0.quantity', '5.0000');
    expect($balance())->toBe('95.0000')
        ->and(DB::table('stock_entries')->where('type', 'sample_use')->value('order_id'))->toBe($this->order);

    $move = fn (int $id, string $what, array $body) => $this->patchJson("/api/v1/sampling/size-samples/{$id}/{$what}", $body);
    $move($sample, 'making', ['status' => 'in_making'])->assertOk();
    $move($sample, 'making', ['status' => 'ready'])->assertOk();
    $move($sample, 'buyer', ['status' => 'sent', 'date' => '2026-12-13', 'reference' => 'AWB-2'])->assertOk();
    $this->postJson("{$this->url}/size-samples", $size)->assertUnprocessable();
    $move($sample, 'buyer', ['status' => 'returned', 'date' => '2026-12-14', 'comments' => 'Sleeve long'])->assertOk();
    $this->postJson("{$this->url}/size-samples", $size)->assertOk()->assertJsonPath('data.size_samples.1.round', 2);

    // Cutting waits for the order's own approval record.
    $order = Order::query()->findOrFail($this->order);
    expect(fn () => app(Cutting::class)->requireApproval($order))->toThrow(ValidationException::class);
    $this->putJson("/api/v1/orders/{$this->order}/approval", ['approval_date' => '2026-12-15', 'approval_reference' => 'Bulk OK', 'approved_by' => 'Buyer'])->assertOk();
    app(Cutting::class)->requireApproval($order->refresh());
    expect($this->getJson($this->url)->json('data.order.approval.reference'))->toBe('Bulk OK');
});

it('leaves approvals and buying of earlier orders as they were', function () {
    // An approval recorded before this module, on an order the migration marks as not needing colour approval.
    DB::table('orders')->where('id', $this->order)->update(['approval_date' => '2026-11-01', 'approval_reference' => 'Old mail', 'approved_by' => 'Buyer', 'colour_approval_required' => false]);
    $migration = require database_path('migrations/2027_01_01_000100_create_sampling_tables.php');
    $order = Order::query()->findOrFail($this->order);

    app(Cutting::class)->requireApproval($order);
    $migration->down();
    $migration->up();
    $after = Order::query()->findOrFail($this->order);

    app(Cutting::class)->requireApproval($after);
    expect($after->getAttribute('approval_reference'))->toBe('Old mail')
        ->and($after->getAttribute('approval_date')->format('Y-m-d'))->toBe('2026-11-01')
        ->and((bool) $after->getAttribute('colour_approval_required'))->toBeFalse();
});
