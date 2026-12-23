<?php

namespace Database\Seeders;

use App\Models\Designation;

/** Permissions are declared in config/permissions.php; this adds the menu entry and, on an empty list,
 * the usual designations of a ready-made garment factory. The factory edits them afterwards. */
class DesignationModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Access', 'sort' => 80, 'children' => [
                ['title' => 'Designations', 'permission' => 'designations.view', 'path' => '/designations', 'icon' => 'list', 'sort' => 40],
            ]],
        ];
    }

    public function run(): void
    {
        parent::run();

        if (Designation::query()->doesntExist()) {
            foreach (['Managing Director', 'Director', 'General Manager', 'Deputy General Manager', 'Assistant General Manager', 'Manager', 'Deputy Manager', 'Assistant Manager', 'Senior Executive', 'Executive', 'Officer', 'Senior Merchandiser', 'Merchandiser', 'Assistant Merchandiser', 'Industrial Engineer', 'Production Manager', 'Floor In-charge', 'Line Chief', 'Supervisor', 'Pattern Master', 'Cutting Master', 'Sample Man', 'Quality Controller', 'Quality Inspector', 'Store Keeper', 'Mechanic', 'Electrician', 'Sewing Operator', 'Cutter', 'Iron Man', 'Packer', 'Helper'] as $name) {
                Designation::query()->create(['name' => $name]);
            }
        }
    }
}
