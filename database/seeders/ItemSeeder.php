<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $kamal = User::query()->where('email', 'user@findit.lk')->first() ?? User::query()->first();
        $nimali = User::query()->where('email', 'nimali@findit.lk')->first() ?? $kamal;
        $kasun = User::query()->where('email', 'kasun@findit.lk')->first() ?? $kamal;
        $admin = User::query()->where('email', 'admin@findit.lk')->first() ?? $kamal;

        if (! $kamal) {
            return;
        }

        $categories = Category::query()->pluck('id', 'name');

        $sampleItems = [
            [
                'user_id' => $kamal->id,
                'category_id' => $categories['Electronics'] ?? 1,
                'type' => 'lost',
                'title' => 'Samsung Galaxy A54 (Navy Blue)',
                'description' => 'Lost near Colombo Fort Railway Station platform 3 during evening rush hour. Has a clear matte case with a small crack near the camera.',
                'date_occurred' => now()->subDays(2)->toDateString(),
                'location' => 'Colombo Fort',
                'status' => 'published',
                'approved_at' => now()->subDays(2),
            ],
            [
                'user_id' => $nimali->id,
                'category_id' => $categories['Wallets'] ?? 1,
                'type' => 'found',
                'title' => 'Brown Leather Bifold Wallet',
                'description' => 'Found on a Kandy–Colombo intercity bus seat. Contains bank cards and a student ID. Handed over to station security.',
                'date_occurred' => now()->subDays(1)->toDateString(),
                'location' => 'Kandy',
                'status' => 'published',
                'approved_at' => now()->subDay(),
            ],
            [
                'user_id' => $kasun->id,
                'category_id' => $categories['Documents'] ?? 1,
                'type' => 'found',
                'title' => 'SLIATE Student Record Book & NIC Sleeve',
                'description' => 'Found near Nawalapitiya bus stand shelter. Kept safely for owner verification.',
                'date_occurred' => now()->subDays(3)->toDateString(),
                'location' => 'Nawalapitiya',
                'status' => 'claim_pending',
                'approved_at' => now()->subDays(3),
            ],
            [
                'user_id' => $kamal->id,
                'category_id' => $categories['Bags'] ?? 1,
                'type' => 'lost',
                'title' => 'Black Dell Laptop Backpack',
                'description' => 'Left on Galle Face Green bench near the food stalls. Contains notebook, charger, and an umbrella.',
                'date_occurred' => now()->subDays(4)->toDateString(),
                'location' => 'Galle Face, Colombo',
                'status' => 'published',
                'approved_at' => now()->subDays(4),
            ],
            [
                'user_id' => $nimali->id,
                'category_id' => $categories['Keys'] ?? 1,
                'type' => 'found',
                'title' => 'Honda Car Key Fob with Brass Keyring',
                'description' => 'Found in Peradeniya Botanical Gardens parking area near the main gate.',
                'date_occurred' => now()->toDateString(),
                'location' => 'Peradeniya',
                'status' => 'pending_approval',
                'approved_at' => null,
            ],
            [
                'user_id' => $kasun->id,
                'category_id' => $categories['Books'] ?? 1,
                'type' => 'found',
                'title' => 'HNDIT Software Engineering Textbook',
                'description' => 'Found at Kurunegala Public Library reading room. Returned to owner after verification.',
                'date_occurred' => now()->subDays(8)->toDateString(),
                'location' => 'Kurunegala',
                'status' => 'recovered',
                'approved_at' => now()->subDays(7),
            ],
        ];

        foreach ($sampleItems as $itemData) {
            Item::query()->firstOrCreate(
                ['title' => $itemData['title'], 'location' => $itemData['location']],
                $itemData
            );
        }

        $claimItem = Item::query()->where('status', 'claim_pending')->first();
        if ($claimItem) {
            Claim::query()->firstOrCreate(
                ['claim_reference' => 'CLM-2026-0001'],
                [
                    'item_id' => $claimItem->id,
                    'user_id' => $kamal->id,
                    'ownership_details' => 'The record book has registration number NAWI/IT/2026/F/020 inside the cover.',
                    'status' => 'pending',
                ]
            );
        }

        $recoveredItem = Item::query()->where('status', 'recovered')->first();
        if ($recoveredItem) {
            Claim::query()->firstOrCreate(
                ['claim_reference' => 'CLM-2026-0002'],
                [
                    'item_id' => $recoveredItem->id,
                    'user_id' => $nimali->id,
                    'ownership_details' => 'My name and batch code are written on the inside title page.',
                    'status' => 'approved',
                    'admin_notes' => 'Verified with library staff and returned.',
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now()->subDays(5),
                ]
            );
        }
    }
}
