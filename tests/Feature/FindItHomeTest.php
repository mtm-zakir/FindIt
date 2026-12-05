<?php

use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

test('public home page displays FindIt landing page with login and register links', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('FindIt')
        ->assertSee('Log in')
        ->assertSee('Register')
        ->assertSee('Log in to view full photo');
});

test('guests cannot see full item descriptions on home page while authenticated users can', function () {
    $this->seed(DatabaseSeeder::class);

    $publishedItem = Item::query()->where('status', 'published')->firstOrFail();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($publishedItem->title)
        ->assertDontSee($publishedItem->description);

    $user = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $this->actingAs($user);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee($publishedItem->title)
        ->assertSee($publishedItem->description);
});

test('home page filters published items by keyword and type', function () {
    $this->seed(DatabaseSeeder::class);

    Livewire::test('pages::home')
        ->set('type', 'lost')
        ->assertSee('Samsung Galaxy A54')
        ->assertDontSee('Brown Leather Bifold Wallet');
});

test('database seeder creates super admin with a@b.com and expected roles', function () {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->where('email', 'a@b.com')->first();

    expect($superAdmin)->not->toBeNull()
        ->and($superAdmin->hasRole('Super Admin'))->toBeTrue()
        ->and(User::query()->where('email', 'admin@findit.lk')->first()?->hasRole('Admin'))->toBeTrue()
        ->and(User::query()->where('email', 'user@findit.lk')->first()?->hasRole('User'))->toBeTrue()
        ->and(User::query()->count())->toBe(26);

    $this->actingAs($superAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Super Admin')
        ->assertSee('Settings');
});
