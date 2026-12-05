<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

test('regular user cannot access users index', function () {
    $this->seed(DatabaseSeeder::class);

    $regularUser = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $this->actingAs($regularUser);

    $this->get(route('users.index'))->assertForbidden();
});

test('super admin can view, create, edit, and delete users', function () {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->where('email', 'a@b.com')->firstOrFail();
    $this->actingAs($superAdmin);

    $this->get(route('users.index'))->assertOk()->assertSee('Users');
    $this->get(route('users.create'))->assertOk()->assertSee('Create User');

    Livewire::test('pages::users.create')
        ->set('name', 'Test Member')
        ->set('email', 'member@findit.lk')
        ->set('phone', '779998888')
        ->set('role', 'User')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('save')
        ->assertHasErrors(['phone']);

    Livewire::test('pages::users.create')
        ->set('name', 'Test Member')
        ->set('email', 'member@findit.lk')
        ->set('phone', '0779998888')
        ->set('role', 'User')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('users.index'));

    $created = User::query()->where('email', 'member@findit.lk')->firstOrFail();
    expect($created->phone)->toBe('0779998888')
        ->and($created->hasRole('User'))->toBeTrue();

    $this->get(route('users.show', $created))->assertOk()->assertSee('Test Member');

    Livewire::test('pages::users.edit', ['user' => $created])
        ->set('name', 'Updated Member')
        ->set('role', 'Admin')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('users.index'));

    expect($created->fresh()->name)->toBe('Updated Member')
        ->and($created->fresh()->hasRole('Admin'))->toBeTrue();

    Livewire::test('pages::users.index')
        ->call('deleteUser', $created->id);

    expect(User::query()->find($created->id))->toBeNull();
});
