<?php

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('guests cannot access protected item image route or item detail pages', function () {
    $this->seed(DatabaseSeeder::class);
    $item = Item::query()->firstOrFail();

    $this->get(route('items.show', $item))->assertRedirect(route('login'));
    $this->get(route('items.image', $item))->assertRedirect(route('login'));
});

test('found item requires photograph and enters pending approval while lost item publishes immediately', function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');

    $user = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $category = Category::query()->firstOrFail();
    $this->actingAs($user);

    // Regular user uses Member Portal routes, not Admin Portal routes
    $this->get(route('items.report-lost'))->assertForbidden();
    $this->get(route('items.report-found'))->assertForbidden();
    $this->get(route('portal.report-lost'))->assertOk()->assertSee('Report Lost Item');
    $this->get(route('portal.report-found'))->assertOk()->assertSee('Report Found Item');

    // Found without photo fails validation (T-05)
    Livewire::test('pages::portal.report-found')
        ->set('title', 'Found Silver Watch')
        ->set('category_id', (string) $category->id)
        ->set('description', 'Found near Kandy clock tower.')
        ->set('date_occurred', now()->toDateString())
        ->set('location', 'Kandy')
        ->call('save')
        ->assertHasErrors(['photos']);

    // Found with multiple photos succeeds and enters pending_approval
    $photo1 = UploadedFile::fake()->image('watch1.jpg');
    $photo2 = UploadedFile::fake()->image('watch2.jpg');
    Livewire::test('pages::portal.report-found')
        ->set('title', 'Found Silver Watch')
        ->set('category_id', (string) $category->id)
        ->set('description', 'Found near Kandy clock tower.')
        ->set('date_occurred', now()->toDateString())
        ->set('location', 'Kandy')
        ->set('photos', [$photo1, $photo2])
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('swal:success');

    $foundItem = Item::query()->where('title', 'Found Silver Watch')->firstOrFail();
    expect($foundItem->status)->toBe('pending_approval')
        ->and($foundItem->type)->toBe('found')
        ->and($foundItem->image_path)->not->toBeNull()
        ->and($foundItem->gallery_images)->toHaveCount(2);

    $this->get(route('items.image', ['item' => $foundItem, 'index' => 1]))->assertOk();

    // Lost item publishes immediately without requiring photo
    Livewire::test('pages::portal.report-lost')
        ->set('title', 'Lost Blue Backpack')
        ->set('category_id', (string) $category->id)
        ->set('description', 'Lost near Colombo Fort station.')
        ->set('date_occurred', now()->toDateString())
        ->set('location', 'Colombo')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('swal:success');

    $lostItem = Item::query()->where('title', 'Lost Blue Backpack')->firstOrFail();
    expect($lostItem->status)->toBe('published')
        ->and($lostItem->type)->toBe('lost');

    // Authenticated user can view protected image
    $this->get(route('items.image', $foundItem))->assertOk();
});

test('user cannot edit another users report', function () {
    $this->seed(DatabaseSeeder::class);

    $owner = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $otherUser = User::query()->where('email', 'nimali@findit.lk')->firstOrFail();
    $item = Item::query()->where('user_id', $owner->id)->firstOrFail();

    $this->actingAs($otherUser)
        ->get(route('items.edit', $item))
        ->assertForbidden();
});

test('user can submit claim and admin can approve item and claim', function () {
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $admin = User::query()->where('email', 'admin@findit.lk')->firstOrFail();
    $pendingItem = Item::query()->where('status', 'pending_approval')->firstOrFail();

    // Admin approves pending found report (T-10)
    $this->actingAs($admin);
    Livewire::test('pages::items.show', ['item' => $pendingItem])
        ->call('approveItem');

    expect($pendingItem->fresh()->status)->toBe('published');

    // User is redirected from admin items.show to member portal.items.show and submits ownership claim (T-08)
    $this->actingAs($user);
    $this->get(route('items.show', $pendingItem))
        ->assertRedirect(route('portal.items.show', $pendingItem));

    $this->get(route('portal.items.show', $pendingItem))
        ->assertOk()
        ->assertSee('Posted By')
        ->assertSee('Submit Ownership Claim to Admin');

    Livewire::test('pages::portal.item-show', ['item' => $pendingItem->fresh()])
        ->set('ownership_details', 'Honda Civic 2020 key with brass tag attached.')
        ->call('submitClaim')
        ->assertHasNoErrors();

    $claim = Claim::query()->where('item_id', $pendingItem->id)->latest('id')->firstOrFail();
    expect($claim->claim_reference)->toStartWith('CLM-')
        ->and($claim->status)->toBe('pending');

    // Regular user cannot access categories management
    $this->get(route('categories.index'))->assertForbidden();

    // Admin can review claims and access categories
    $this->actingAs($admin);
    $this->get(route('categories.index'))->assertOk();
    Livewire::test('pages::claims.index')
        ->call('approveClaim', $claim->id);

    expect($claim->fresh()->status)->toBe('approved')
        ->and($pendingItem->fresh()->status)->toBe('recovered');
});
