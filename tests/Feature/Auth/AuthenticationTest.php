<?php

use App\Models\Student;
use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('Email or student ID');
    $this->get(route('student.login'))->assertRedirect(route('login'));
});

test('a shared identifier is authenticated only when exactly one account matches the password', function () {
    $user = User::factory()->create(['email' => 'shared@example.com']);
    $student = Student::factory()->create(['student_number' => $user->email]);

    $this->post(route('login'), ['email' => $user->email, 'password' => $user->email])
        ->assertRedirect(route('student.password'));
    $this->assertAuthenticatedAs($student, 'student');
    $this->post(route('student.logout'));

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'));

    $student->password = bcrypt('password');
    $student->save();
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->assertGuest('student');
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
