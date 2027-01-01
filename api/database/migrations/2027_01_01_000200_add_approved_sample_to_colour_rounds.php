<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which supplier's sample the buyer chose when approving a colour. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colour_rounds', function (Blueprint $table) {
            $table->foreignId('material_sample_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('colour_rounds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('material_sample_id');
        });
    }
};
