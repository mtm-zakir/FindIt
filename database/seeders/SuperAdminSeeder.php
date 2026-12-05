<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'a@b.com'],
            [
                'name' => 'Super Admin',
                'phone' => '0770000001',
                'is_active' => true,
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        $superAdmin->syncRoles(['Super Admin']);
    }
}
