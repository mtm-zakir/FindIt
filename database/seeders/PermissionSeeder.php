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
            'Notifications' => [
                'Notifications-Page',
            ],
            'Report' => [
                'Report-Lost-Page',
                'Report-Found-Page',
            ],
            'Items' => [
                'Items-Page',
                'Items-Edit',
                'Items-View',
                'Items-Delete',
                'Items-Approve',
            ],
            'Claims' => [
                'Claims-Page',
                'Claims-Edit',
                'Claims-View',
                'Claims-Delete',
                'Claims-Approval',
            ],
            'Categories' => [
                'Categories-Page',
                'Categories-Create',
                'Categories-Edit',
                'Categories-View',
                'Categories-Delete',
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
                'Settings-Company',
            ],
            'Portal' => [
                'Portal-Dashboard',
                'Portal-Reports',
                'Portal-Report-Lost',
                'Portal-Report-Found',
                'Portal-Claims',
                'Portal-Notifications',
                'Portal-Profile',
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
