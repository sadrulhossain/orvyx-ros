<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Material goes to the floor as an issue, optionally against one batch.
        Schema::table('issue_requests', fn (Blueprint $table) => $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete());
        Schema::table('issues', fn (Blueprint $table) => $table->foreignId('batch_id')->nullable()->constrained()->restrictOnDelete());

        // Finished goods received into the store name the carton and the dispatch they belong to.
        Schema::table('store_receipts', function (Blueprint $table) {
            $table->foreignId('carton_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('delivery_out_id')->nullable()->constrained('deliveries_out')->nullOnDelete();
        });

        // Replaced by issues: what the floor has received is what the store issued to the order.
        Schema::dropIfExists('material_readiness');
    }

    public function down(): void
    {
        Schema::create('material_readiness', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->date('received_on');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['order_id', 'material_id']);
        });
        Schema::table('store_receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_out_id');
            $table->dropConstrainedForeignId('carton_id');
        });
        Schema::table('issues', fn (Blueprint $table) => $table->dropConstrainedForeignId('batch_id'));
        Schema::table('issue_requests', fn (Blueprint $table) => $table->dropConstrainedForeignId('batch_id'));
    }
};
