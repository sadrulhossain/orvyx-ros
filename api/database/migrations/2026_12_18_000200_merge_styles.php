<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Styles take the garment details and the bill of materials rules that production planning needs. All additive.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('styles', function (Blueprint $table) {
            $table->string('garment_type', 40)->nullable();
            $table->string('label_main', 100)->nullable();
            $table->string('label_size', 100)->nullable();
            $table->string('label_care', 100)->nullable();
            $table->jsonb('fabric_composition')->nullable();
            $table->string('fabric_quality', 100)->nullable();
            $table->foreignId('fabric_certification_id')->nullable()->constrained('certifications')->nullOnDelete();
            $table->string('supplier_preference', 150)->nullable();
            $table->unsignedSmallInteger('buttons_front')->nullable();
            $table->unsignedSmallInteger('buttons_cuff')->nullable();
            $table->unsignedSmallInteger('pocket_count')->nullable();
            $table->string('wash_instruction', 500)->nullable();
        });

        Schema::table('style_bom_lines', function (Blueprint $table) {
            $table->string('basis', 12)->default('per_piece');
            $table->string('rounding', 16)->default('none');
            $table->boolean('by_colour_set')->default(false);
            $table->string('notes', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('style_bom_lines', fn (Blueprint $table) => $table->dropColumn(['basis', 'rounding', 'by_colour_set', 'notes']));
        Schema::table('styles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fabric_certification_id');
            $table->dropColumn(['garment_type', 'label_main', 'label_size', 'label_care', 'fabric_composition', 'fabric_quality', 'supplier_preference', 'buttons_front', 'buttons_cuff', 'pocket_count', 'wash_instruction']);
        });
    }
};
