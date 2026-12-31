<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The floor layout of an order on a line: which machine stands at which numbered position.
        Schema::create('order_line_layout_machines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_line_setup_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->foreignId('machine_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['order_line_setup_id', 'position'], 'layout_position_unique');
            $table->unique(['order_line_setup_id', 'machine_id'], 'layout_machine_unique');
            $table->index('machine_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_line_layout_machines');
    }
};
