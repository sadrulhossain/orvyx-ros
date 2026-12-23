<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Base of the optional demo master data: run by hand, safe to repeat (a record whose code or name is there
 * already is left as it is) and refused in production.
 */
abstract class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data is not for a production installation.');
        }

        DB::transaction(fn () => $this->fill());
    }

    abstract protected function fill(): void;
}
