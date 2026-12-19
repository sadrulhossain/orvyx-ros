<?php

use App\Models\Buyer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->supplier = Supplier::query()->create(['code' => 'SUP-1', 'name' => 'Mill']);
    $this->bank = PaymentMethod::query()->where('key', 'bank')->firstOrFail();
    $this->invoice = Invoice::query()->create(['supplier_id' => $this->supplier->id, 'number' => 'INV-1', 'invoice_date' => '2026-01-05', 'due_date' => '2026-01-20', 'amount' => 1000000]);

    $this->as = function (string $role): User {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user, 'api');

        return $user;
    };

    $this->pay = fn (int $amount, array $allocations = [], string $transaction = 'TX-1') => $this->postJson('/api/v1/payments', [
        'direction' => 'supplier_payment', 'supplier_id' => $this->supplier->id, 'payment_method_id' => $this->bank->id,
        'payment_date' => '2026-02-01', 'transaction_number' => $transaction, 'amount' => $amount, 'allocations' => $allocations,
    ]);

    $this->approve = function (int $id): void {
        ($this->as)('general_manager');
        $this->patchJson("/api/v1/payments/{$id}/status", ['status' => 'approved'])->assertOk();
        ($this->as)('accounts_officer');
    };

    $this->shows = fn (int $paid, string $status) => $this->getJson("/api/v1/invoices/{$this->invoice->id}")->assertOk()->assertJsonPath('data.paid', $paid)->assertJsonPath('data.status', $status);
});

it('counts a payment only after approval by someone else', function (): void {
    ($this->as)('accounts_officer');
    $id = ($this->pay)(400000, [['invoice_id' => $this->invoice->id, 'amount' => 400000]])->assertCreated()->json('data.id');
    ($this->shows)(0, 'unpaid');
    $this->patchJson("/api/v1/payments/{$id}/status", ['status' => 'approved'])->assertForbidden();

    ($this->approve)($id);
    ($this->shows)(400000, 'partly_paid');
});

it('refuses over-allocation, a repeated transaction number and another party', function (): void {
    ($this->as)('accounts_officer');
    ($this->pay)(2000000, [['invoice_id' => $this->invoice->id, 'amount' => 1000100]])->assertUnprocessable();
    ($this->pay)(50000, [['invoice_id' => $this->invoice->id, 'amount' => 50100]])->assertUnprocessable();
    expect(Payment::query()->count())->toBe(0);

    ($this->pay)(700000, [['invoice_id' => $this->invoice->id, 'amount' => 700000]])->assertCreated();
    ($this->pay)(10000, [], 'tx-1')->assertUnprocessable();
    // The waiting payment already holds 7000 of the invoice.
    ($this->pay)(400000, [['invoice_id' => $this->invoice->id, 'amount' => 300100]], 'TX-2')->assertUnprocessable();

    $other = Supplier::query()->create(['code' => 'SUP-2', 'name' => 'Other']);
    $foreign = Invoice::query()->create(['supplier_id' => $other->id, 'number' => 'X', 'invoice_date' => '2026-01-05', 'amount' => 10000]);
    ($this->pay)(10000, [['invoice_id' => $foreign->id, 'amount' => 10000]], 'TX-3')->assertUnprocessable();

    $this->patchJson("/api/v1/invoices/{$this->invoice->id}", ['amount' => 699900])->assertUnprocessable();
    $this->deleteJson("/api/v1/invoices/{$this->invoice->id}")->assertConflict();
});

it('keeps the rest as an advance and corrects by reversal', function (): void {
    ($this->as)('accounts_officer');
    $id = ($this->pay)(1500000)->assertCreated()->assertJsonPath('data.unallocated', 1500000)->json('data.id');
    ($this->approve)($id);
    $this->postJson("/api/v1/payments/{$id}/allocations", ['allocations' => [['invoice_id' => $this->invoice->id, 'amount' => 1000000]]])->assertOk()->assertJsonPath('data.unallocated', 500000);
    ($this->shows)(1000000, 'paid');

    $this->getJson('/api/v1/ageing?direction=supplier_payment')->assertOk()->assertJsonPath('data.0.advance', 500000)->assertJsonPath('data.0.net', -500000);

    ($this->as)('general_manager');
    $reversal = ['payment_date' => '2026-02-03', 'reason' => 'Cheque bounced'];
    $this->postJson("/api/v1/payments/{$id}/reversal", $reversal)->assertCreated()->assertJsonPath('data.amount', -1500000);
    $this->postJson("/api/v1/payments/{$id}/reversal", $reversal)->assertUnprocessable();

    ($this->as)('accounts_officer');
    ($this->shows)(0, 'unpaid');
    // The number can be used again once the payment is reversed.
    ($this->pay)(10000)->assertCreated();
    expect(fn () => Payment::query()->findOrFail($id)->delete())->toThrow(LogicException::class);

    $this->getJson("/api/v1/statements/supplier_payment/{$this->supplier->id}?from=2026-02-01")->assertOk()
        ->assertJsonPath('data.opening', 1000000)->assertJsonPath('data.closing', 1000000)->assertJsonCount(2, 'data.lines');
    $this->get("/api/v1/statements/supplier_payment/{$this->supplier->id}/export")->assertOk();
});

it('records buyer receipts against buyer invoices and ages what is overdue', function (): void {
    $buyer = Buyer::query()->create(['code' => 'BUY-1', 'name' => 'Buyer']);
    ($this->as)('accounts_officer');
    $invoice = $this->postJson('/api/v1/buyer-invoices', ['buyer_id' => $buyer->id, 'number' => 'S-1', 'invoice_date' => '2026-01-01', 'due_date' => '2026-01-02', 'amount' => 900000])->assertCreated()->json('data.id');

    $id = $this->postJson('/api/v1/payments', ['direction' => 'buyer_receipt', 'buyer_id' => $buyer->id, 'payment_method_id' => PaymentMethod::query()->where('key', 'cash')->value('id'), 'payment_date' => '2026-02-01', 'amount' => 300000, 'allocations' => [['invoice_id' => $invoice, 'amount' => 300000]]])->assertCreated()->json('data.id');
    ($this->approve)($id);

    $this->getJson('/api/v1/ageing?direction=buyer_receipt')->assertOk()->assertJsonPath('data.0.older', 600000);
    $this->getJson("/api/v1/buyer-invoices/{$invoice}")->assertJsonPath('data.balance', 600000);
});

it('reports each overdue invoice once', function (): void {
    ($this->as)('accounts_officer');
    $this->artisan('payments:notify-overdue')->expectsOutput('1 overdue invoices reported.')->assertOk();
    $this->artisan('payments:notify-overdue')->expectsOutput('0 overdue invoices reported.')->assertOk();

    expect($this->getJson('/api/v1/me/notifications')->getContent())->toContain('INV-1');
});

it('keeps the register from those without the permission and seeds methods once', function (): void {
    $this->getJson('/api/v1/payments')->assertUnauthorized();
    ($this->as)('storekeeper');

    foreach (['payments', 'buyer-invoices', 'payment-methods', 'ageing?direction=supplier_payment'] as $path) {
        $this->getJson("/api/v1/{$path}")->assertForbidden();
    }

    $count = DB::table('payment_methods')->count();
    $this->seed(DatabaseSeeder::class);
    expect(DB::table('payment_methods')->count())->toBe($count);
});

it('pays a foreign invoice in its own currency and keeps currencies apart', function (): void {
    ($this->as)('accounts_officer');
    $usd = Invoice::query()->create(['supplier_id' => $this->supplier->id, 'number' => 'USD-1', 'invoice_date' => '2026-01-06', 'amount' => 500000, 'currency' => 'USD']);
    $payment = fn (array $extra, array $allocations, string $transaction) => $this->postJson('/api/v1/payments', [
        'direction' => 'supplier_payment', 'supplier_id' => $this->supplier->id, 'payment_method_id' => $this->bank->id,
        'payment_date' => '2026-02-01', 'transaction_number' => $transaction, 'amount' => 600000, 'allocations' => $allocations, ...$extra,
    ]);
    $toUsd = [['invoice_id' => $usd->id, 'amount' => 500000]];

    $payment(['currency' => 'USD'], $toUsd, 'A')->assertUnprocessable()->assertJsonValidationErrors('exchange_rate', 'error.details');
    $payment([], $toUsd, 'B')->assertUnprocessable();
    $payment(['currency' => 'USD', 'exchange_rate' => 110], [['invoice_id' => $this->invoice->id, 'amount' => 100]], 'C')->assertUnprocessable();
    $this->getJson("/api/v1/payments/open-invoices?direction=supplier_payment&party_id={$this->supplier->id}&currency=USD")->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.number', 'USD-1');

    $id = $payment(['currency' => 'USD', 'exchange_rate' => '117.255'], $toUsd, 'D')->assertCreated()
        ->assertJsonPath('data.currency', 'USD')->assertJsonPath('data.exchange_rate', '117.255000')->assertJsonPath('data.bdt_amount', 70353000)->json('data.id');
    $this->patchJson("/api/v1/invoices/{$usd->id}", ['currency' => 'EUR'])->assertUnprocessable();
    ($this->approve)($id);

    $this->getJson('/api/v1/ageing?direction=supplier_payment')->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.currency', 'BDT')->assertJsonPath('data.0.net', 1000000)
        ->assertJsonPath('data.1.currency', 'USD')->assertJsonPath('data.1.net', -100000);
    $statement = "/api/v1/statements/supplier_payment/{$this->supplier->id}";
    $this->getJson($statement)->assertOk()->assertJsonPath('data.currency', 'BDT')->assertJsonPath('data.closing', 1000000)->assertJsonPath('data.currencies', ['BDT', 'USD']);
    $this->getJson("{$statement}?currency=USD")->assertOk()->assertJsonPath('data.closing', -100000)->assertJsonCount(2, 'data.lines');

    ($this->as)('general_manager');
    $this->postJson("/api/v1/payments/{$id}/reversal", ['payment_date' => '2026-02-03', 'reason' => 'Returned'])->assertCreated()
        ->assertJsonPath('data.currency', 'USD')->assertJsonPath('data.bdt_amount', -70353000);
});

it('receives a foreign buyer invoice in its own currency', function (): void {
    ($this->as)('accounts_officer');
    $buyer = Buyer::query()->create(['code' => 'BUY-1', 'name' => 'Brand']);
    $invoice = $this->postJson('/api/v1/buyer-invoices', ['buyer_id' => $buyer->id, 'number' => 'EXP-1', 'invoice_date' => '2026-01-05', 'amount' => 800000, 'currency' => 'USD'])
        ->assertCreated()->assertJsonPath('data.currency', 'USD')->json('data.id');
    $receipt = fn (array $extra, string $transaction) => $this->postJson('/api/v1/payments', [
        'direction' => 'buyer_receipt', 'buyer_id' => $buyer->id, 'payment_method_id' => $this->bank->id, 'payment_date' => '2026-02-01',
        'transaction_number' => $transaction, 'amount' => 300000, 'allocations' => [['invoice_id' => $invoice, 'amount' => 300000]], ...$extra,
    ]);

    $receipt([], 'R1')->assertUnprocessable();
    $id = $receipt(['currency' => 'USD', 'exchange_rate' => 110], 'R2')->assertCreated()->assertJsonPath('data.bdt_amount', 33000000)->json('data.id');
    $this->patchJson("/api/v1/buyer-invoices/{$invoice}", ['currency' => 'EUR'])->assertUnprocessable();
    ($this->approve)($id);

    $this->getJson("/api/v1/buyer-invoices/{$invoice}")->assertOk()->assertJsonPath('data.paid', 300000)->assertJsonPath('data.status', 'partly_paid');
    $this->getJson('/api/v1/ageing?direction=buyer_receipt')->assertOk()->assertJsonPath('data.0.currency', 'USD')->assertJsonPath('data.0.net', 500000);
    $this->getJson("/api/v1/statements/buyer_receipt/{$buyer->id}")->assertOk()->assertJsonPath('data.currency', 'USD')->assertJsonPath('data.closing', 500000);
});
