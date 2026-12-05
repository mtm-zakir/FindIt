<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $defaultRoles = [
            'Super Admin' => null, // all permissions
            'Admin' => [
                'Dashboard-Page',
                'Items-Page', 'Items-Report-Lost', 'Items-Report-Found', 'Items-Edit', 'Items-View', 'Items-Delete', 'Items-Approve',
                'Claims-Page', 'Claims-Create', 'Claims-Edit', 'Claims-Review', 'Claims-Delete',
                'Categories-Page', 'Categories-Manage',
                'Users-Page', 'Users-Create', 'Users-Edit', 'Users-View', 'Users-Delete',
                'Roles-Page', 'Roles-Create', 'Roles-Edit', 'Roles-View', 'Roles-Delete',
                'Settings-Profile', 'Settings-Security', 'Settings-Appearance',
            ],
            'User' => [
                'Dashboard-Page',
                'Items-Page', 'Items-Report-Lost', 'Items-Report-Found', 'Items-Edit', 'Items-View',
                'Claims-Page', 'Claims-Create', 'Claims-Edit',
                'Settings-Profile', 'Settings-Security', 'Settings-Appearance',
            ],
        ];

        foreach ($defaultRoles as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            if ($permissions === null) {
                $role->syncPermissions(Permission::all());
            } else {
                $role->syncPermissions(Permission::query()->whereIn('name', $permissions)->get());
            }
        }
    }
}
