<?php

use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleUsersSeeder;
use Database\Seeders\SampleOrderSeeder;

beforeEach(function (): void {
    config([
        'access.demo_password' => 'Demo-password-1',
        'access.superadmin.email' => 'admin@orvyx-ros.localhost',
        'access.superadmin.password' => 'Super-password-1',
    ]);
    $this->seed(DatabaseSeeder::class);
});

it('takes the sample order from quotation to closing, once, and leaves the superadmin alone', function (): void {
    $this->seed(SampleOrderSeeder::class);
    $this->seed(SampleOrderSeeder::class);

    $superadmin = User::query()->where('email', 'admin@orvyx-ros.localhost')->sole();

    expect(Order::query()->where('number', SampleOrderSeeder::ORDER)->sole()->status)->toBe('closed')
        ->and($superadmin->getRoleNames()->all())->toBe(['superadmin'])
        ->and(User::query()->where('email', RoleUsersSeeder::email('admin'))->sole()->getRoleNames()->all())->toBe(['admin']);
});

it('refuses to take over a superadmin account', function (): void {
    User::query()->where('email', 'admin@orvyx-ros.localhost')->update(['email' => RoleUsersSeeder::email('viewer')]);

    expect(fn () => $this->seed(RoleUsersSeeder::class))->toThrow(RuntimeException::class);
});
