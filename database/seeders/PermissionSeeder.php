<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionsByModule = [
            'Dashboard' => [
                'Dashboard-Page',
            ],
            'Items' => [
                'Items-Page',
                'Items-Report-Lost',
                'Items-Report-Found',
                'Items-Edit',
                'Items-View',
                'Items-Delete',
                'Items-Approve',
            ],
            'Claims' => [
                'Claims-Page',
                'Claims-Create',
                'Claims-Edit',
                'Claims-Review',
                'Claims-Delete',
            ],
            'Categories' => [
                'Categories-Page',
                'Categories-Manage',
            ],
            'Users' => [
                'Users-Page',
                'Users-Create',
                'Users-Edit',
                'Users-View',
                'Users-Delete',
            ],
            'Roles' => [
                'Roles-Page',
                'Roles-Create',
                'Roles-Edit',
                'Roles-View',
                'Roles-Delete',
            ],
            'Settings' => [
                'Settings-Profile',
                'Settings-Security',
                'Settings-Appearance',
            ],
        ];

        $allCurrentPermissions = [];

        foreach ($permissionsByModule as $permissions) {
            foreach ($permissions as $permissionName) {
                Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]);
                $allCurrentPermissions[] = $permissionName;
            }
        }

        Permission::query()->whereNotIn('name', $allCurrentPermissions)->delete();
    }
}
