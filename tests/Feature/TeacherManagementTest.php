<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

test('only administrators have the teacher management ability', function (?string $role, bool $allowed) {
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows('manage-teachers'))->toBe($allowed);
})->with([
    'administrator' => [User::ROLE_ADMINISTRATOR, true],
    'teacher' => [User::ROLE_TEACHER, false],
    'unapproved' => [null, false],
]);

test('guests and teachers cannot manage teacher accounts', function () {
    $teacher = User::factory()->teacher()->create();

    $this->get(route('teachers.index'))->assertRedirect(route('login'));
    $this->actingAs($teacher)->get(route('teachers.index'))->assertForbidden();
    $this->actingAs($teacher)->post(route('teachers.store'), [
        'name' => 'New Teacher',
        'email' => 'new-teacher@example.test',
        'password' => 'test-password',
        'password_confirmation' => 'test-password',
    ])->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'new-teacher@example.test']);
});

test('an administrator can create a teacher without accepting a forged role', function () {
    $administrator = User::factory()->administrator()->create();

    $response = $this->actingAs($administrator)->post(route('teachers.store'), [
        'name' => 'New Teacher',
        'email' => 'new-teacher@example.test',
        'password' => 'test-password',
        'password_confirmation' => 'test-password',
        'role' => User::ROLE_ADMINISTRATOR,
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('teachers.index'));
    $teacher = User::where('email', 'new-teacher@example.test')->firstOrFail();
    expect($teacher->role)->toBe(User::ROLE_TEACHER)
        ->and(Hash::check('test-password', $teacher->password))->toBeTrue();
});

test('teacher creation rejects duplicate emails and invalid passwords', function () {
    $administrator = User::factory()->administrator()->create();
    $existing = User::factory()->teacher()->create();

    $this->actingAs($administrator)->post(route('teachers.store'), [
        'name' => 'Duplicate',
        'email' => $existing->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors(['email', 'password']);

    expect(User::count())->toBe(2);
});

test('an administrator can approve a pending account without changing its password', function () {
    $administrator = User::factory()->administrator()->create();
    $pending = User::factory()->create();
    $passwordHash = $pending->password;

    $this->actingAs($administrator)->put(route('teachers.update', $pending), [
        'name' => 'Approved Teacher',
        'email' => $pending->email,
        'role' => User::ROLE_ADMINISTRATOR,
    ])->assertSessionHasNoErrors()->assertRedirect(route('teachers.index'));

    expect($pending->refresh()->role)->toBe(User::ROLE_TEACHER)
        ->and($pending->name)->toBe('Approved Teacher')
        ->and($pending->password)->toBe($passwordHash);
});

test('administrators cannot edit or delete another administrator through teacher management', function () {
    $administrator = User::factory()->administrator()->create();
    $otherAdministrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)->get(route('teachers.edit', $otherAdministrator))->assertNotFound();
    $this->actingAs($administrator)->put(route('teachers.update', $otherAdministrator), [
        'name' => 'Changed',
        'email' => $otherAdministrator->email,
    ])->assertNotFound();
    $this->actingAs($administrator)->delete(route('teachers.destroy', $otherAdministrator))->assertNotFound();

    expect($otherAdministrator->fresh()->role)->toBe(User::ROLE_ADMINISTRATOR)
        ->and($otherAdministrator->fresh()->name)->toBe($otherAdministrator->name);
});

test('an administrator can search for and delete teacher accounts', function () {
    $administrator = User::factory()->administrator()->create();
    $teacher = User::factory()->teacher()->create(['name' => 'Unique Teacher']);
    $other = User::factory()->teacher()->create(['name' => 'Another Teacher']);

    $this->actingAs($administrator)->get(route('teachers.index', ['search' => 'Unique']))
        ->assertOk()->assertSee('Unique Teacher')->assertDontSee('Another Teacher');
    $this->actingAs($administrator)->delete(route('teachers.destroy', $teacher))
        ->assertRedirect(route('teachers.index'));

    $this->assertDatabaseMissing('users', ['id' => $teacher->id]);
    $this->assertDatabaseHas('users', ['id' => $other->id]);
});

test('administrators can open teacher creation and editing forms', function () {
    $administrator = User::factory()->administrator()->create();
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($administrator)->get(route('teachers.create'))->assertOk();
    $this->actingAs($administrator)->get(route('teachers.edit', $teacher))->assertOk()->assertSee($teacher->name);
});

test('administrator password changes invalidate staff sessions', function () {
    $administrator = User::factory()->administrator()->create();
    $teacher = User::factory()->teacher()->create();
    $oldSessionHash = auth()->guard('web')->hashPasswordForCookie($teacher->password);

    $this->actingAs($administrator)->get(route('teachers.edit', $teacher))->assertSee('New password');
    $this->put(route('teachers.update', $teacher), [
        'name' => $teacher->name,
        'email' => $teacher->email,
        'password' => 'replacement-password',
        'password_confirmation' => 'replacement-password',
    ])->assertSessionHasNoErrors()->assertRedirect(route('teachers.index'));
    expect(Hash::check('replacement-password', $teacher->fresh()->password))->toBeTrue()
        ->and(Hash::check('password', $teacher->fresh()->password))->toBeFalse();

    $this->actingAs($teacher->fresh())->withSession(['password_hash_web' => $oldSessionHash])
        ->get(route('dashboard'))->assertRedirect(route('login'));
});
