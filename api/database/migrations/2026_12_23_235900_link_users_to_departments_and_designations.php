<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Department and designation were typed text; they become rows that users point to. Typed values are carried over. */
return new class extends Migration
{
    private const LISTS = ['department' => 'departments', 'designation' => 'designations'];

    public function up(): void
    {
        foreach (self::LISTS as $field => $table) {
            Schema::table('users', fn (Blueprint $t) => $t->foreignId("{$field}_id")->nullable()->constrained($table)->restrictOnDelete());

            foreach (DB::table('users')->whereNotNull($field)->get(['id', $field]) as $user) {
                $name = trim((string) $user->{$field});

                if ($name === '') {
                    continue;
                }

                // Spellings that differ only in case are one entry.
                $id = DB::table($table)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->value('id')
                    ?? DB::table($table)->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);

                DB::table('users')->where('id', $user->id)->update(["{$field}_id" => $id]);
            }

            Schema::table('users', fn (Blueprint $t) => $t->dropColumn($field));
        }
    }

    public function down(): void
    {
        foreach (self::LISTS as $field => $table) {
            Schema::table('users', fn (Blueprint $t) => $t->string($field, 120)->nullable());

            foreach (DB::table($table)->get(['id', 'name']) as $row) {
                DB::table('users')->where("{$field}_id", $row->id)->update([$field => $row->name]);
            }

            Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId("{$field}_id"));
        }
    }
};
