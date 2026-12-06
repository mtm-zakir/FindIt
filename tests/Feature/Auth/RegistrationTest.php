<?php

use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'phone' => '0771234567',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('portal.dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('registration requires valid 10-digit mobile number starting with 0', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'invalidphone@example.com',
        'phone' => '771234567',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors(['phone']);
    $this->assertGuest();
});
