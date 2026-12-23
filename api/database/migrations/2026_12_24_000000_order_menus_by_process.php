<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Puts the entries of an existing menu in the order the work happens. A new installation has no rows yet here
 * and gets the same order from the module seeders. Replaces a manual order set on the Menus page.
 */
return new class extends Migration
{
    private const SORT = [
        'group:orders' => 9,
        'styles.view' => 10,
        'orders.view' => 20,
        'units.view' => 10,
        'unit_conversions.view' => 20,
        'material_categories.view' => 30,
        'colours.view' => 40,
        'sizes.view' => 50,
        'certifications.view' => 60,
        'materials.view' => 70,
        'suppliers.view' => 80,
        'supplier_materials.view' => 90,
        'buyers.view' => 100,
        'locations.view' => 10,
        'lots.view' => 20,
        'stock.view' => 30,
        'issue_requests.view' => 40,
        'issues.view' => 50,
        'store_receipts.view' => 60,
        'stock_counts.view' => 70,
        'adjustments.view' => 80,
        'payment_methods.view' => 10,
        'buyer_invoices.view' => 20,
        'payments.view' => 30,
        'payments.reports' => 40,
        'floor_reports.fabric' => 10,
        'floor_reports.production' => 20,
        'floor_reports.quality' => 30,
        'floor_reports.rework' => 40,
        'floor_reports.stations' => 50,
        'reports.stock_movement' => 60,
        'reports.stock_age' => 70,
        'reports.valuation' => 80,
        'roles.view' => 10,
        'permissions.view' => 20,
        'departments.view' => 30,
        'designations.view' => 40,
        'users.view' => 50,
        'menus.view' => 60,
        'settings.view' => 70,
        'notification_templates.view' => 80,
        'audit.view' => 90,
        'backups.manage' => 100,
    ];

    public function up(): void
    {
        foreach (self::SORT as $key => $sort) {
            DB::table('menus')->where('key', $key)->update(['sort' => $sort]);
        }
    }

    public function down(): void
    {
        // The earlier order is not restored.
    }
};
