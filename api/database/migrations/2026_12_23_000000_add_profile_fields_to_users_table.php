<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 40)->nullable();
            $table->string('employee_code', 40)->nullable()->unique();
            $table->string('designation', 120)->nullable();
            $table->string('department', 120)->nullable();
            $table->text('address')->nullable();
            // Path kept by MediaService (see docs/PATTERNS.md, Uploads).
            $table->string('image')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'employee_code', 'designation', 'department', 'address', 'image']);
        });
    }
};
