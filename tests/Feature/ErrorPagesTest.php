<?php

use App\Models\User;

test('missing pages show the custom not found page', function () {
    $this->get('/page-that-does-not-exist')
        ->assertNotFound()
        ->assertSeeText('Page not found')
        ->assertSeeText('Return home');
});

test('forbidden pages show the custom access denied page', function () {
    $this->actingAs(User::factory()->teacher()->create())
        ->get(route('teachers.index'))
        ->assertForbidden()
        ->assertSeeText('Access denied')
        ->assertSeeText('Return home');
});

test('json requests still receive json errors', function () {
    $this->getJson('/page-that-does-not-exist')
        ->assertNotFound()
        ->assertJsonStructure(['message']);

    $this->actingAs(User::factory()->teacher()->create())
        ->getJson(route('teachers.index'))
        ->assertForbidden()
        ->assertJsonStructure(['message']);
});
