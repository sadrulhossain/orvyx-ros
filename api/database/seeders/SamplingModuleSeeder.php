<?php

namespace Database\Seeders;

/** Permissions are declared in config/permissions.php; this adds the menu entry. */
class SamplingModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Merchandising', 'icon' => 'briefcase', 'sort' => 10, 'children' => [
                ['title' => 'Samples and LC', 'permission' => 'sampling.view', 'path' => '/sampling', 'icon' => 'clipboard', 'sort' => 25],
            ]],
        ];
    }
}
