<?php

use App\Support\Money;
use App\Support\Reports;
use App\Support\Settings;
use Brick\Math\BigDecimal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// The conversion of stored money from 1/100 to 1/10000: every total is the same amount before and after.

beforeEach(function (): void {
    $this->migration = require database_path('migrations/2026_12_18_000000_convert_money_to_ten_thousandths.php');
    $this->seed();
    $this->artisan('db:seed', ['--class' => 'DemoSeeder'])->assertOk();
    Settings::set(['approval_adjustment_limit' => 500000]);

    // Each total in currency units, at the given number of stored units to one.
    $this->totals = function (int $units): array {
        $of = fn (int|string|null $stored): string => (string) BigDecimal::of($stored ?? 0)->dividedBy($units, 4);

        return [
            'ledger' => $of(DB::scalar('select round(sum(quantity * unit_cost), ?) from stock_entries', [$units === 100 ? 0 : -2])),
            'valuation' => $of(DB::scalar('select round(sum(e.quantity * l.unit_price), ?) from stock_entries e join lots l on l.id = e.lot_id', [$units === 100 ? 0 : -2])),
            'invoices' => $of(DB::table('invoices')->sum('amount')),
            'payments' => $of(DB::table('payments')->sum('amount')),
            'allocations' => $of(DB::table('payment_allocations')->sum('amount')),
            'orders' => $of(DB::scalar('select sum(quantity * unit_price)::bigint from purchase_order_lines')),
            'limit' => $of((int) Settings::get('approval_adjustment_limit')),
        ];
    };
});

it('keeps every total through the rollback and the conversion', function (): void {
    $now = ($this->totals)(Money::UNITS);
    expect($now['valuation'])->not->toBe('0.0000')->and($now['payments'])->not->toBe('0.0000')
        ->and(Reports::valuation())->not->toBeEmpty();

    $this->migration->down();
    expect(($this->totals)(100))->toBe($now);

    $this->migration->up();
    expect(($this->totals)(Money::UNITS))->toBe($now);
});

it('leaves the append-only guards on', function (): void {
    expect(fn () => DB::table('stock_entries')->update(['unit_cost' => 1]))->toThrow(QueryException::class);
});

it('refuses to cut amounts finer than the old unit', function (): void {
    DB::table('invoices')->limit(1)->update(['amount' => 12345]);

    expect(fn () => $this->migration->down())->toThrow(RuntimeException::class, 'invoices.amount');
});
