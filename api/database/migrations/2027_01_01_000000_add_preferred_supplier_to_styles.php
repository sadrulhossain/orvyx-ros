<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('styles', function (Blueprint $table) {
            $table->foreignId('preferred_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
        });

        // A typed name that matches a supplier is carried over. The old text column stays, so nothing typed is lost.
        DB::statement('UPDATE styles SET preferred_supplier_id = (SELECT MIN(s.id) FROM suppliers s WHERE LOWER(s.name) = LOWER(TRIM(styles.supplier_preference))) WHERE supplier_preference IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('styles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preferred_supplier_id');
        });
    }
};
