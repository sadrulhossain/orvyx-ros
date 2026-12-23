<?php

use App\Models\Buyer;
use App\Models\Line;
use App\Models\Machine;
use App\Models\Material;
use App\Models\Operation;
use App\Models\Supplier;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoMasterDataSeeder;

it('seeds the demo master data once, however often it is run', function (): void {
    $this->seed(DatabaseSeeder::class);
    expect(Buyer::query()->count())->toBe(0)->and(Line::query()->count())->toBe(0);

    $this->seed(DemoMasterDataSeeder::class);
    $counts = fn () => array_map(fn (string $model) => $model::query()->count(), [Buyer::class, Supplier::class, Material::class, Line::class, Machine::class, Operation::class]);
    $first = $counts();
    $this->seed(DemoMasterDataSeeder::class);

    expect($counts())->toBe($first)->and(min($first))->toBeGreaterThan(0);
});
