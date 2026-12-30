<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A free-issue check-in has no purchase order to take the order from. Null is general stock. */
    public function up(): void
    {
        Schema::table('deliveries', fn (Blueprint $table) => $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('deliveries', fn (Blueprint $table) => $table->dropConstrainedForeignId('order_id'));
    }
};
