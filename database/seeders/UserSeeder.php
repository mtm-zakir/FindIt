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

        // 2. 24 Sample Registered Users (total 25 users in UserSeeder)
        $sampleUsers = [
            ['name' => 'Kamal Perera', 'email' => 'user@findit.lk', 'phone' => '0712345678', 'is_active' => true],
            ['name' => 'Nimali Silva', 'email' => 'nimali@findit.lk', 'phone' => '0763456789', 'is_active' => true],
            ['name' => 'Kasun Jayawardena', 'email' => 'kasun@findit.lk', 'phone' => '0754567890', 'is_active' => true],
            ['name' => 'Amaya Fernando', 'email' => 'amaya@findit.lk', 'phone' => '0772113344', 'is_active' => true],
            ['name' => 'Dilshan Wickramasinghe', 'email' => 'dilshan@findit.lk', 'phone' => '0713224455', 'is_active' => true],
            ['name' => 'Tharindu Bandara', 'email' => 'tharindu@findit.lk', 'phone' => '0774335566', 'is_active' => true],
            ['name' => 'Sanduni Ratnayake', 'email' => 'sanduni@findit.lk', 'phone' => '0765446677', 'is_active' => true],
            ['name' => 'Chathura Senanayake', 'email' => 'chathura@findit.lk', 'phone' => '0706557788', 'is_active' => true],
            ['name' => 'Hashini Gunasekara', 'email' => 'hashini@findit.lk', 'phone' => '0777668899', 'is_active' => true],
            ['name' => 'Nuwan Karunaratne', 'email' => 'nuwan@findit.lk', 'phone' => '0718779900', 'is_active' => true],
            ['name' => 'Sachini Wijesinghe', 'email' => 'sachini@findit.lk', 'phone' => '0759881010', 'is_active' => true],
            ['name' => 'Isuru Dissanayake', 'email' => 'isuru@findit.lk', 'phone' => '0771092020', 'is_active' => true],
            ['name' => 'Kavindi Rajapaksa', 'email' => 'kavindi@findit.lk', 'phone' => '0762103030', 'is_active' => true],
            ['name' => 'Lahiru Herath', 'email' => 'lahiru@findit.lk', 'phone' => '0713214040', 'is_active' => true],
            ['name' => 'Madhavi Ekanayake', 'email' => 'madhavi@findit.lk', 'phone' => '0774325050', 'is_active' => true],
            ['name' => 'Pasan Liyanage', 'email' => 'pasan@findit.lk', 'phone' => '0705436060', 'is_active' => true],
            ['name' => 'Rashmi Gunawardena', 'email' => 'rashmi@findit.lk', 'phone' => '0776547070', 'is_active' => true],
            ['name' => 'Supun Ranasinghe', 'email' => 'supun@findit.lk', 'phone' => '0717658080', 'is_active' => true],
            ['name' => 'Upeksha Amarasinghe', 'email' => 'upeksha@findit.lk', 'phone' => '0768769090', 'is_active' => true],
            ['name' => 'Vimukthi Pathirana', 'email' => 'vimukthi@findit.lk', 'phone' => '0759871122', 'is_active' => true],
            ['name' => 'Yashodha Mendis', 'email' => 'yashodha@findit.lk', 'phone' => '0771122233', 'is_active' => true],
            ['name' => 'Zainab Farook', 'email' => 'zainab@findit.lk', 'phone' => '0712233344', 'is_active' => true],
            ['name' => 'Fathima Rizvi', 'email' => 'fathima@findit.lk', 'phone' => '0763344455', 'is_active' => true],
            ['name' => 'Rohan De Silva', 'email' => 'rohan@findit.lk', 'phone' => '0774455566', 'is_active' => false],
        ];

        $password = bcrypt('password');

        foreach ($sampleUsers as $userData) {
            $user = User::query()->updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'phone' => $userData['phone'],
                    'is_active' => $userData['is_active'],
                    'password' => $password,
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles(['User']);
        }
    }
}
