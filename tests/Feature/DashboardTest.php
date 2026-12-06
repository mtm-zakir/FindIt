<?php

use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('non-admin users are redirected from admin dashboard to member portal', function () {
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $this->actingAs($user);

    $this->get(route('dashboard'))->assertRedirect(route('portal.dashboard'));
    $this->get(route('portal.dashboard'))->assertOk()->assertSee('Member Workspace');
});

test('dashboard displays live database counts rather than hardcoded values', function () {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->where('email', 'a@b.com')->firstOrFail();
    $this->actingAs($superAdmin);

    $lostCount = Item::query()->where('type', 'lost')->count();
    $foundCount = Item::query()->where('type', 'found')->count();
    $totalUsers = User::query()->count();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee((string) $lostCount)
        ->assertSee((string) $foundCount)
        ->assertSee((string) $totalUsers);
});
