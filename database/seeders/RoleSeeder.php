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
                'Notifications-Page',
                'Report-Lost-Page', 'Report-Found-Page',
                'Items-Page', 'Items-Edit', 'Items-View', 'Items-Delete', 'Items-Approve',
                'Claims-Page', 'Claims-Edit', 'Claims-View', 'Claims-Delete', 'Claims-Approval',
                'Categories-Page', 'Categories-Create', 'Categories-Edit', 'Categories-View', 'Categories-Delete',
                'Users-Page', 'Users-Create', 'Users-Edit', 'Users-View', 'Users-Delete',
                'Roles-Page', 'Roles-Create', 'Roles-Edit', 'Roles-View', 'Roles-Delete',
                'Settings-Profile', 'Settings-Security', 'Settings-Company',
            ],
            'User' => [
                'Portal-Dashboard',
                'Portal-Reports',
                'Portal-Report-Lost',
                'Portal-Report-Found',
                'Portal-Claims',
                'Portal-Notifications',
                'Portal-Profile',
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
