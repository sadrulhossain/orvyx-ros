<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Goods procurement: supplier offers, material and size samples, buyer rounds and letters of credit. The order's approval is left as it is. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained();
            $table->foreignId('supplier_id')->constrained();
            $table->bigInteger('price');
            $table->char('currency', 3);
            $table->decimal('exchange_rate', 12, 6);
            $table->unsignedSmallInteger('lead_time_days');
            $table->string('note', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('material_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained();
            $table->foreignId('colour_id')->constrained();
            $table->foreignId('supplier_id')->nullable()->constrained();
            $table->decimal('quantity', 12, 4);
            $table->foreignId('unit_id')->constrained();
            $table->date('requested_date');
            $table->date('received_date')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('colour_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained();
            $table->foreignId('colour_id')->constrained();
            $table->date('sent_date');
            $table->string('reference', 100);
            $table->string('status', 20);
            $table->date('decided_date')->nullable();
            $table->string('comments', 1000)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'material_id', 'colour_id']);
        });

        Schema::create('size_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('size_id')->constrained();
            $table->unsignedSmallInteger('round');
            $table->unsignedSmallInteger('pieces');
            $table->string('status', 20);
            $table->date('requested_date');
            $table->date('sent_date')->nullable();
            $table->string('reference', 100)->nullable();
            $table->date('decided_date')->nullable();
            $table->string('comments', 1000)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['order_id', 'size_id', 'round']);
        });

        Schema::create('size_sample_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('size_sample_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lot_id')->constrained();
            $table->foreignId('location_id')->constrained();
            $table->decimal('quantity', 20, 4);
            $table->date('issued_date');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('letters_of_credit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('number', 60)->unique();
            $table->string('bank', 150);
            $table->bigInteger('amount');
            $table->char('currency', 3);
            $table->decimal('exchange_rate', 12, 6);
            $table->date('shipment_deadline');
            $table->string('status', 20);
            $table->boolean('imported')->default(false);
            $table->string('arrival_port', 100)->nullable();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Which colour a purchase order line buys; left empty it stands for every colour of the good.
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->foreignId('colour_id')->nullable()->constrained();
        });

        // Orders placed before this module never had samples recorded, so buying for them is not blocked.
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('colour_approval_required')->default(false);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('colour_approval_required')->default(true)->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('colour_approval_required'));
        Schema::table('purchase_order_lines', fn (Blueprint $table) => $table->dropConstrainedForeignId('colour_id'));

        foreach (['letters_of_credit', 'size_sample_issues', 'size_samples', 'colour_rounds', 'material_samples', 'supplier_offers'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
