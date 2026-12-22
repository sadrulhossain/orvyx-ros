<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * One permission per report. Whoever held `reports.view` or `floor_reports.view` gets every report of that kind,
 * so nobody gains or loses access; the old permission and its menu entry are then removed.
 */
return new class extends Migration
{
    private const SPLIT = [
        'reports.view' => ['reports.stock_movement', 'reports.stock_age', 'reports.valuation'],
        'floor_reports.view' => ['floor_reports.production', 'floor_reports.quality', 'floor_reports.fabric', 'floor_reports.stations', 'floor_reports.rework'],
    ];

    public function up(): void
    {
        foreach (self::SPLIT as $old => $new) {
            $oldId = DB::table('permissions')->where('name', $old)->where('guard_name', 'api')->value('id');

            // A fresh database has nothing to carry over; permissions:sync creates the new ones with their default grants.
            if ($oldId === null) {
                DB::table('menus')->where('key', $old)->delete();

                continue;
            }

            foreach ($new as $name) {
                $id = DB::table('permissions')->where('name', $name)->where('guard_name', 'api')->value('id')
                    ?? DB::table('permissions')->insertGetId(['name' => $name, 'guard_name' => 'api', 'created_at' => now(), 'updated_at' => now()]);

                foreach (DB::table('role_has_permissions')->where('permission_id', $oldId)->pluck('role_id') as $roleId) {
                    DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $id, 'role_id' => $roleId]);
                }

                foreach (DB::table('model_has_permissions')->where('permission_id', $oldId)->get() as $row) {
                    DB::table('model_has_permissions')->insertOrIgnore(['permission_id' => $id, 'model_type' => $row->model_type, 'model_id' => $row->model_id]);
                }
            }

            DB::table('role_has_permissions')->where('permission_id', $oldId)->delete();
            DB::table('model_has_permissions')->where('permission_id', $oldId)->delete();
            DB::table('permissions')->where('id', $oldId)->delete();

            DB::table('menus')->where('key', $old)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Not reversible: the split cannot know which report a role was meant to keep.
    }
};
