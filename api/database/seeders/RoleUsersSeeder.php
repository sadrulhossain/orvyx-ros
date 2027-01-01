<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * One demonstration user for every role except superadmin, all with DEMO_USER_PASSWORD from api/.env.
 * Safe to repeat (the password is set again) and refused in production: `php artisan db:seed --class=RoleUsersSeeder`.
 */
class RoleUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo users are not for a production installation.');
        }

        $password = config('access.demo_password')
            ?: throw new RuntimeException('Set DEMO_USER_PASSWORD in api/.env first.');

        $this->addMissingRoles();

        $roles = Role::query()->where('guard_name', ModuleSeeder::GUARD)
            ->where('name', '!=', config('access.superadmin_role'))->orderBy('id')->pluck('name');

        foreach ($roles as $role) {
            $existing = User::query()->where('email', self::email($role))->first();

            // Never take over a superadmin account, whatever its address.
            if ($existing?->hasRole(config('access.superadmin_role'), ModuleSeeder::GUARD)) {
                throw new RuntimeException(self::email($role).' belongs to a superadmin; it was left as it is.');
            }

            $user = User::query()->updateOrCreate(['email' => self::email($role)], [
                'name' => Str::headline($role).' (demo)',
                'password' => $password,
                'email_verified_at' => now(),
            ]);
            $user->syncRoles([$role]);
        }
    }

    /** An installation made before a default role existed does not have it (RolesSeeder adds them once only). */
    private function addMissingRoles(): void
    {
        foreach (config('permissions.grants') as $name => $permissions) {
            $role = Role::findOrCreate($name, ModuleSeeder::GUARD);

            if ($role->wasRecentlyCreated) {
                $role->givePermissionTo(Permission::query()->where('guard_name', ModuleSeeder::GUARD)->whereIn('name', $permissions)->get());
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function email(string $role): string
    {
        // admin@ is the usual superadmin address (SUPERADMIN_EMAIL), so the admin role gets another one.
        return ($role === 'admin' ? 'administrator' : str_replace('_', '.', $role)).'@orvyx-ros.localhost';
    }
}
