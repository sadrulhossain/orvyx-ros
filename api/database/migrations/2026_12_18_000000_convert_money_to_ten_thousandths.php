<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Money moves from whole 1/100 to whole 1/10000 of its currency (App\Support\Money): every stored value x 100.
// PostgreSQL runs the migration in one transaction, so it converts everything or nothing.
return new class extends Migration
{
    private const COLUMNS = [
        'approval_steps' => ['amount'],
        'buyer_invoices' => ['amount'],
        'invoices' => ['amount', 'tax_amount'],
        'lots' => ['unit_price'],
        'payment_allocations' => ['amount'],
        'payments' => ['amount'],
        'purchase_order_lines' => ['unit_price'],
        'stock_entries' => ['unit_cost'],
        'suppliers' => ['credit_limit'],
    ];

    /** Append-only tables: their guard is off for the conversion only. */
    private const GUARDS = [
        'stock_entries' => 'stock_entries_no_change',
        'payment_allocations' => 'payment_allocations_no_change',
    ];

    private const SETTINGS = ['approval_requisition_limit', 'approval_purchase_order_limit', 'approval_adjustment_limit', 'approval_stock_count_limit'];

    public function up(): void
    {
        $this->convert('%s * 100');
    }

    public function down(): void
    {
        // A value finer than 1/100 has no old form, so it stops the rollback instead of being cut.
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->whereRaw("{$column} % 100 <> 0")->exists()) {
                    throw new RuntimeException("{$table}.{$column} holds amounts finer than 0.01; they cannot be rolled back.");
                }
            }
        }

        if (DB::table('setting_values')->whereIn('key', self::SETTINGS)->whereRaw('value::bigint % 100 <> 0')->exists()) {
            throw new RuntimeException('An approval limit is finer than 0.01; it cannot be rolled back.');
        }

        $this->convert('%s / 100');
    }

    private function convert(string $expression): void
    {
        foreach (self::GUARDS as $table => $trigger) {
            DB::unprepared("alter table {$table} disable trigger {$trigger}");
        }

        foreach (self::COLUMNS as $table => $columns) {
            $set = array_map(fn (string $c) => "{$c} = ".sprintf($expression, $c), $columns);
            DB::statement("update {$table} set ".implode(', ', $set));
        }

        // Settings are stored as JSON, here a plain whole number.
        DB::table('setting_values')->whereIn('key', self::SETTINGS)->update(['value' => DB::raw('('.sprintf($expression, 'value::bigint').')::text')]);

        foreach (self::GUARDS as $table => $trigger) {
            DB::unprepared("alter table {$table} enable trigger {$trigger}");
        }
    }
};
