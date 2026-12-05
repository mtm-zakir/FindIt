<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('regular user cannot access roles index', function () {
    $this->seed(DatabaseSeeder::class);

    $regularUser = User::query()->where('email', 'user@findit.lk')->firstOrFail();
    $this->actingAs($regularUser);

    $this->get(route('roles.index'))->assertForbidden();
});

test('super admin can view, create, edit, and delete custom roles', function () {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->where('email', 'a@b.com')->firstOrFail();
    $this->actingAs($superAdmin);

    $this->get(route('roles.index'))->assertOk()->assertSee('Roles');
    $this->get(route('roles.create'))->assertOk()->assertSee('Create Role');

    $permIds = Permission::query()->take(3)->pluck('id')->all();

    Livewire::test('pages::roles.create')
        ->set('name', 'Moderator')
        ->set('selectedPermissions', $permIds)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('roles.index'));

    $role = Role::query()->where('name', 'Moderator')->firstOrFail();
    expect($role->permissions()->count())->toBe(3);

    $this->get(route('roles.show', $role))->assertOk()->assertSee('Moderator');

    Livewire::test('pages::roles.edit', ['role' => $role])
        ->set('name', 'Item Moderator')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('roles.index'));

    expect($role->fresh()->name)->toBe('Item Moderator');

    Livewire::test('pages::roles.index')
        ->call('deleteRole', $role->id);

    expect(Role::query()->find($role->id))->toBeNull();
});

test('super admin role cannot be deleted', function () {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->where('email', 'a@b.com')->firstOrFail();
    $superAdminRole = Role::query()->where('name', 'Super Admin')->firstOrFail();

    $this->actingAs($superAdmin);

    Livewire::test('pages::roles.index')
        ->call('deleteRole', $superAdminRole->id);

    expect(Role::query()->where('name', 'Super Admin')->exists())->toBeTrue();
});
