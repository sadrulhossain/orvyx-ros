<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lists Quotations between Styles and Orders: moves the existing menu row into Merchandising and drops the group
 * that held only it. A new installation has no rows yet here and gets the same menu from the module seeders.
 */
return new class extends Migration
{
    public function up(): void
    {
        $merchandising = DB::table('menus')->where('key', 'group:merchandising')->value('id');

        if ($merchandising === null) {
            return;
        }

        DB::table('menus')->where('key', 'quotations.view')->update(['parent_id' => $merchandising, 'sort' => 15]);

        $orders = DB::table('menus')->where('key', 'group:orders')->value('id');

        // Kept if the client moved other entries into it.
        if ($orders !== null && DB::table('menus')->where('parent_id', $orders)->doesntExist()) {
            DB::table('menus')->where('id', $orders)->delete();
        }
    }

    public function down(): void
    {
        // The earlier menu is not restored.
    }
};
