<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A sheet now counts one order's lots, or general lots (by_order with no order). Older sheets count all. */
    public function up(): void
    {
        Schema::table('stock_counts', function (Blueprint $table): void {
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('by_order')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('stock_counts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('order_id');
            $table->dropColumn('by_order');
        });
    }
};
