<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// One set of master data for the whole suite (docs/MERGE_MAP.md): the columns production planning needs are added
// to the store's tables. Every new column is nullable or has a default, so existing rows stay valid.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', fn (Blueprint $table) => $table->boolean('active')->default(true));

        Schema::table('material_categories', function (Blueprint $table) {
            $table->string('code', 30)->nullable();
            $table->boolean('active')->default(true);
        });

        Schema::table('sizes', function (Blueprint $table) {
            $table->string('code', 30)->nullable();
            $table->boolean('active')->default(true);
        });

        Schema::table('colours', function (Blueprint $table) {
            $table->string('hex', 9)->nullable();
            $table->boolean('active')->default(true);
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->string('composition', 150)->nullable();
            $table->string('specification', 500)->nullable();
            $table->decimal('wastage_percent', 5, 2)->default(0);
            // The unit a material is bought in and how many stock units it holds, e.g. 1 gross = 144 buttons.
            $table->foreignId('purchase_unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->decimal('purchase_factor', 14, 4)->nullable();
        });

        Schema::table('unit_conversions', fn (Blueprint $table) => $table->decimal('factor', 18, 8)->change());

        // Codes are how planning screens name sizes and colours; a row without one takes its name.
        foreach (['material_categories', 'sizes', 'colours'] as $table) {
            DB::statement("update {$table} set code = left(name, 30) where code is null or code = ''");
        }
    }

    public function down(): void
    {
        Schema::table('unit_conversions', fn (Blueprint $table) => $table->decimal('factor', 18, 6)->change());
        Schema::table('materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_unit_id');
            $table->dropColumn(['composition', 'specification', 'wastage_percent', 'purchase_factor']);
        });
        Schema::table('colours', fn (Blueprint $table) => $table->dropColumn(['hex', 'active']));
        Schema::table('sizes', fn (Blueprint $table) => $table->dropColumn(['code', 'active']));
        Schema::table('material_categories', fn (Blueprint $table) => $table->dropColumn(['code', 'active']));
        Schema::table('units', fn (Blueprint $table) => $table->dropColumn('active'));
    }
};
