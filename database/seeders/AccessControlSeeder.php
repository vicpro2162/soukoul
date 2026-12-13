<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = collect(config('access_control.permissions'))
            ->keys()
            ->mapWithKeys(fn (string $name): array => [
                $name => Permission::firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]),
            ]);

        foreach (config('access_control.default_permissions') as $roleName => $defaultPermissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            if ($defaultPermissions === '*') {
                $role->givePermissionTo($permissions->values());

                continue;
            }

            foreach ($defaultPermissions as $permissionName) {
                $role->givePermissionTo($permissions[$permissionName]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
