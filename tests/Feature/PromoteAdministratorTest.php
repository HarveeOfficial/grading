<?php

use App\Models\User;

test('the local command grants administrator access to an existing account', function () {
    $user = User::factory()->create(['email' => 'admin@example.test']);

    $this->artisan('users:promote-administrator', ['email' => 'admin@example.test'])
        ->assertSuccessful();

    expect($user->refresh()->isAdministrator())->toBeTrue();
});

test('the local command fails when the account does not exist', function () {
    $this->artisan('users:promote-administrator', ['email' => 'missing@example.test'])
        ->assertFailed();

    expect(User::count())->toBe(0);
});
