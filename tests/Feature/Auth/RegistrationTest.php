<?php

use App\Models\User;

test('public registration is unavailable', function () {
    $this->get('/register')->assertNotFound();
    $this->get('/')->assertDontSee('href="'.url('/register').'"', false);
    $this->get('/login')->assertDontSee('href="'.url('/register').'"', false);
    $this->actingAs(User::factory()->create())->get('/register')->assertNotFound();
});

test('public registration cannot create an account', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => User::ROLE_ADMINISTRATOR,
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});
