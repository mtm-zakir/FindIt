<?php

use App\Http\Controllers\ItemImageController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('portal', 'pages::portal.dashboard')->name('portal.dashboard');
    Route::livewire('portal/reports', 'pages::portal.reports')->name('portal.reports');
    Route::livewire('portal/items/{item}', 'pages::portal.item-show')->name('portal.items.show');
    Route::livewire('portal/report-lost', 'pages::portal.report-lost')->name('portal.report-lost');
    Route::livewire('portal/report-found', 'pages::portal.report-found')->name('portal.report-found');
    Route::livewire('portal/claims', 'pages::portal.claims')->name('portal.claims');
    Route::livewire('portal/notifications', 'pages::portal.notifications')->name('portal.notifications');
    Route::livewire('portal/profile', 'pages::portal.profile')->name('portal.profile');
    Route::livewire('portal/security', 'pages::portal.security')->name('portal.security');
    Route::livewire('notifications', 'pages::notifications.index')->name('notifications.index');
    Route::post('notifications/dismiss-login-modal', function () {
        session()->forget('show_login_notifications_modal');

        return response()->noContent();
    })->name('notifications.dismiss-login-modal');

    Route::livewire('items', 'pages::items.index')->name('items.index');
    Route::livewire('items/report-lost', 'pages::items.report-lost')->name('items.report-lost');
    Route::livewire('items/report-found', 'pages::items.report-found')->name('items.report-found');
    Route::livewire('items/{item}', 'pages::items.show')->name('items.show');
    Route::livewire('items/{item}/edit', 'pages::items.edit')->name('items.edit');
    Route::get('items/{item}/image', ItemImageController::class)->name('items.image');

    Route::livewire('claims', 'pages::claims.index')->name('claims.index');
    Route::livewire('claims/{claim}', 'pages::claims.show')->name('claims.show');
    Route::livewire('claims/{claim}/edit', 'pages::claims.edit')->name('claims.edit');
    Route::livewire('categories', 'pages::categories.index')->name('categories.index');
    Route::livewire('categories/create', 'pages::categories.create')->name('categories.create');
    Route::livewire('categories/{category}', 'pages::categories.show')->name('categories.show');
    Route::livewire('categories/{category}/edit', 'pages::categories.edit')->name('categories.edit');

    Route::livewire('users', 'pages::users.index')->name('users.index');
    Route::livewire('users/create', 'pages::users.create')->name('users.create');
    Route::livewire('users/{user}', 'pages::users.show')->name('users.show');
    Route::livewire('users/{user}/edit', 'pages::users.edit')->name('users.edit');

    Route::livewire('roles', 'pages::roles.index')->name('roles.index');
    Route::livewire('roles/create', 'pages::roles.create')->name('roles.create');
    Route::livewire('roles/{role}', 'pages::roles.show')->name('roles.show');
    Route::livewire('roles/{role}/edit', 'pages::roles.edit')->name('roles.edit');
});

require __DIR__.'/settings.php';
