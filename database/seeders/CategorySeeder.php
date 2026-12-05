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
            ['name' => 'Jewelry & Watches', 'icon' => 'sparkles'],
            ['name' => 'Eyewear', 'icon' => 'eye'],
            ['name' => 'ID & Passports', 'icon' => 'identification'],
            ['name' => 'Bank Cards', 'icon' => 'credit-card'],
            ['name' => 'Laptops & Tablets', 'icon' => 'computer-desktop'],
            ['name' => 'Mobile Phones', 'icon' => 'device-phone-mobile'],
            ['name' => 'Cameras & Audio', 'icon' => 'camera'],
            ['name' => 'Sports Gear', 'icon' => 'trophy'],
            ['name' => 'Umbrellas', 'icon' => 'cloud'],
            ['name' => 'Helmets', 'icon' => 'shield-check'],
            ['name' => 'Medical Items', 'icon' => 'heart'],
            ['name' => 'Pet Accessories', 'icon' => 'tag'],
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
