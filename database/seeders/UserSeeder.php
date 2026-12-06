<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Administrator
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@findit.lk'],
            [
                'name' => 'FindIt Admin',
                'phone' => '0771234567',
                'is_active' => true,
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['Admin']);
    }
}
