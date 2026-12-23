<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds one menu entry per report. */
class ReportModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Reports', 'icon' => 'file-text', 'sort' => 60, 'children' => [
                ['title' => 'Stock movement', 'permission' => 'reports.stock_movement', 'path' => '/reports/stock-movement', 'icon' => 'file-text', 'sort' => 60],
                ['title' => 'Stock age', 'permission' => 'reports.stock_age', 'path' => '/reports/stock-age', 'icon' => 'file-text', 'sort' => 70],
                ['title' => 'Stock valuation', 'permission' => 'reports.valuation', 'path' => '/reports/valuation', 'icon' => 'file-text', 'sort' => 80],
            ]],
        ];
    }
}
