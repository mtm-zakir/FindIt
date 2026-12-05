<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Electronics', 'icon' => 'device-phone-mobile'],
            ['name' => 'Documents', 'icon' => 'document-text'],
            ['name' => 'Wallets', 'icon' => 'wallet'],
            ['name' => 'Bags', 'icon' => 'briefcase'],
            ['name' => 'Keys', 'icon' => 'key'],
            ['name' => 'Books', 'icon' => 'book-open'],
            ['name' => 'Clothing', 'icon' => 'sparkles'],
            ['name' => 'Other', 'icon' => 'cube'],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'icon' => $category['icon'],
                ]
            );
        }
    }
}
