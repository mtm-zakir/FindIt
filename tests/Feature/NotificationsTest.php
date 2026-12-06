<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\NotificationService;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

test('notifications page renders and marks notifications as read', function () {
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $this->actingAs($user);

    $notification = NotificationService::send(
        userId: $user->id,
        type: 'item_match',
        title: 'Possible Match Found!',
        message: 'A found wallet matches your lost wallet report.',
        actionUrl: route('dashboard'),
    );

    expect(NotificationService::summaryFor($user)['unread_count'])->toBe(1);

    $this->get(route('portal.notifications'))
        ->assertOk()
        ->assertSee('Possible Match Found!');

    Livewire::test('pages::portal.notifications')
        ->call('markAsRead', $notification->id);

    expect($notification->fresh()->read_at)->not->toBeNull()
        ->and(NotificationService::summaryFor($user)['unread_count'])->toBe(0);
});

test('approving matching found item notifies lost item owner and login modal shows once per login', function () {
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $admin = User::query()->where('email', 'a@b.com')->firstOrFail();
    $category = Category::query()->firstOrFail();

    $lostItem = Item::query()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'type' => 'lost',
        'title' => 'Black Sony Headphones',
        'description' => 'Lost near Kandy Lake.',
        'date_occurred' => now()->toDateString(),
        'location' => 'Kandy',
        'status' => 'published',
        'approved_at' => now(),
    ]);

    $foundItem = Item::query()->create([
        'user_id' => $admin->id,
        'category_id' => $category->id,
        'type' => 'found',
        'title' => 'Black Sony Headphones Found',
        'description' => 'Found near Kandy Lake bench.',
        'date_occurred' => now()->toDateString(),
        'location' => 'Kandy',
        'status' => 'pending_approval',
    ]);

    $this->actingAs($admin);
    Livewire::test('pages::items.show', ['item' => $foundItem])
        ->call('approveItem');

    expect(UserNotification::query()->where('user_id', $user->id)->where('type', 'item_match')->exists())->toBeTrue();

    // Log out and log back in as user -> modal triggers once and clears session flag
    auth()->logout();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('portal.dashboard', absolute: false));

    expect(session('show_login_notifications_modal'))->toBeTrue();

    $this->get(route('portal.dashboard'))
        ->assertOk()
        ->assertSee('Pending Notifications');

    expect(session('show_login_notifications_modal'))->toBeNull();

    // Navigating again does not show the popup modal until next login
    $this->get(route('portal.notifications'))
        ->assertOk()
        ->assertDontSee('Pending Notifications (');
});
