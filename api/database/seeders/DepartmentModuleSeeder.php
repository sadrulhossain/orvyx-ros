<?php

namespace Database\Seeders;

use App\Models\Department;

/** Permissions are declared in config/permissions.php; this adds the menu entry and, on an empty list,
 * the usual departments of a ready-made garment factory. The factory edits them afterwards. */
class DepartmentModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Access', 'sort' => 80, 'children' => [
                ['title' => 'Departments', 'permission' => 'departments.view', 'path' => '/departments', 'icon' => 'list', 'sort' => 12],
            ]],
        ];
    }

    public function run(): void
    {
        parent::run();

        if (Department::query()->doesntExist()) {
            foreach (['Management', 'Merchandising', 'Sample', 'Industrial Engineering', 'Planning', 'Purchasing', 'Commercial', 'Store', 'Cutting', 'Embroidery and Printing', 'Sewing', 'Washing', 'Finishing and Packing', 'Quality Assurance', 'Maintenance', 'Human Resources and Admin', 'Compliance', 'Accounts and Finance', 'IT'] as $name) {
                Department::query()->create(['name' => $name]);
            }
        }
    }
}
