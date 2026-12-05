<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

test('regular user cannot access categories index', function () {
    $this->seed(DatabaseSeeder::class);

    $regularUser = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $this->actingAs($regularUser);

    $this->get(route('categories.index'))->assertForbidden();
});

test('super admin can view, create, edit, sort, and delete categories', function () {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->where('email', 'a@b.com')->firstOrFail();
    $this->actingAs($superAdmin);

    $this->get(route('categories.index'))->assertOk()->assertSee('Categories');
    $this->get(route('categories.create'))->assertOk()->assertSee('Create Category');

    Livewire::test('pages::categories.create')
        ->set('name', 'Musical Instruments')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('swal:success')
        ->assertRedirect(route('categories.index'));

    $category = Category::query()->where('slug', 'musical-instruments')->firstOrFail();

    $this->get(route('categories.show', $category))->assertOk()->assertSee('Musical Instruments');
    $this->get(route('categories.edit', $category))->assertOk()->assertSee('Edit Category');

    Livewire::test('pages::categories.edit', ['category' => $category])
        ->set('name', 'Acoustic Instruments')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('swal:success')
        ->assertRedirect(route('categories.index'));

    expect($category->fresh()->slug)->toBe('acoustic-instruments');

    Livewire::test('pages::categories.index')
        ->call('sortBy', 'name')
        ->assertSet('sortField', 'name')
        ->assertSet('sortDirection', 'asc')
        ->call('deleteCategory', $category->id)
        ->assertDispatched('swal:success');

    expect(Category::query()->find($category->id))->toBeNull();
});

test('category with existing items cannot be deleted', function () {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->where('email', 'a@b.com')->firstOrFail();
    $this->actingAs($superAdmin);

    $category = Category::query()->whereHas('items')->firstOrFail();

    Livewire::test('pages::categories.index')
        ->call('deleteCategory', $category->id)
        ->assertDispatched('swal:error');

    expect(Category::query()->find($category->id))->not->toBeNull();
    expect(Item::query()->where('category_id', $category->id)->exists())->toBeTrue();
});
