<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Made-up master data to try the screens with. Not part of DatabaseSeeder:
 * `php artisan db:seed --class=DemoMasterDataSeeder`, or one of the three on its own.
 */
class DemoMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([DemoPartnersSeeder::class, DemoMaterialsSeeder::class, DemoFloorSeeder::class]);
    }
}
