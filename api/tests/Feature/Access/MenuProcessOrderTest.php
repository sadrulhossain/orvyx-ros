<?php

use App\Models\Menu;
use Database\Seeders\DatabaseSeeder;

it('seeds submenus in the order the work happens', function (): void {
    $this->seed(DatabaseSeeder::class);

    $under = fn (string $group) => Menu::query()->where('parent_id', Menu::query()->where('key', $group)->value('id'))->orderBy('sort')->pluck('key')->all();

    expect($under('group:merchandising'))->toBe(['styles.view', 'quotations.view', 'orders.view', 'sampling.view'])
        ->and($under('group:purchasing'))->toBe(['requisitions.view', 'purchase_orders.view', 'deliveries.view', 'invoices.view'])
        ->and(Menu::query()->where('key', 'group:orders')->exists())->toBeFalse()
        ->and(array_slice($under('group:access'), 0, 2))->toBe(['roles.view', 'permissions.view']);
});
