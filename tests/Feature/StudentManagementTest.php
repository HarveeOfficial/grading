<?php

use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('only administrators can manage students', function (?string $role) {
    $user = User::factory()->create(['role' => $role]);
    $student = Student::factory()->create();

    $this->actingAs($user)->get(route('students.index'))->assertForbidden();
    $this->actingAs($user)->delete(route('students.destroy', $student))->assertForbidden();
    $this->actingAs($user)->get(route('students.import'))->assertForbidden();

    expect($student->fresh()->trashed())->toBeFalse();
})->with([
    'teacher' => [User::ROLE_TEACHER],
    'unapproved' => [null],
]);

test('guests cannot access students', function () {
    $this->get(route('students.index'))->assertRedirect(route('login'));
});

test('administrators can create, edit, archive and restore students', function () {
    $admin = User::factory()->administrator()->create();
    $attributes = ['student_number' => '00123', 'first_name' => 'Pat', 'middle_name' => null, 'last_name' => 'Lee'];

    $this->actingAs($admin)->get(route('students.create'))->assertOk();
    $this->actingAs($admin)->post(route('students.store'), $attributes)
        ->assertSessionHasNoErrors()->assertRedirect(route('students.index'));
    $student = Student::where('student_number', '00123')->firstOrFail();
    $this->actingAs($admin)->get(route('students.edit', $student))->assertOk()->assertSee('00123');
    $this->actingAs($admin)->put(route('students.update', $student), [...$attributes, 'last_name' => 'Reyes'])
        ->assertSessionHasNoErrors()->assertRedirect(route('students.index'));
    $this->assertDatabaseHas('students', ['id' => $student->id, 'last_name' => 'Reyes']);

    $this->actingAs($admin)->delete(route('students.destroy', $student))->assertRedirect(route('students.index'));
    $this->assertSoftDeleted('students', ['id' => $student->id]);
    $this->actingAs($admin)->get(route('students.index'))->assertDontSee('00123');
    $this->actingAs($admin)->get(route('students.index', ['status' => 'archived']))->assertSee('00123');
    $this->actingAs($admin)->patch(route('students.restore', $student->id))
        ->assertRedirect(route('students.index', ['status' => 'archived']));
    expect($student->fresh()->trashed())->toBeFalse();
});

test('student numbers remain unique even for archived students', function () {
    $admin = User::factory()->administrator()->create();
    $student = Student::factory()->create(['student_number' => '0099']);
    $student->delete();

    $this->actingAs($admin)->post(route('students.store'), [
        'student_number' => '0099', 'first_name' => 'Another', 'last_name' => 'Student',
    ])->assertSessionHasErrors('student_number');

    expect(Student::withTrashed()->count())->toBe(1);
});

test('student required fields and lengths are validated', function () {
    $admin = User::factory()->administrator()->create();

    $this->actingAs($admin)->post(route('students.store'), [
        'student_number' => str_repeat('1', 51), 'first_name' => '', 'last_name' => '',
    ])->assertSessionHasErrors(['student_number', 'first_name', 'last_name']);
    $this->assertDatabaseCount('students', 0);
});

test('student search filters and escapes names', function () {
    $admin = User::factory()->administrator()->create();
    Student::factory()->create(['student_number' => '00077', 'last_name' => '<script>alert(1)</script>']);
    Student::factory()->create(['student_number' => 'OTHER', 'last_name' => 'Unrelated']);

    $this->actingAs($admin)->get(route('students.index', ['search' => '00077']))
        ->assertOk()->assertSee('00077')->assertDontSee('Unrelated')
        ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
});

test('active students cannot be restored and archived students cannot be edited', function () {
    $admin = User::factory()->administrator()->create();
    $student = Student::factory()->create();

    $this->actingAs($admin)->patch(route('students.restore', $student->id))->assertNotFound();
    $student->delete();
    $this->actingAs($admin)->get(route('students.edit', $student->id))->assertNotFound();
});

test('administrators assign and filter students by their current section and derived year', function () {
    $admin = User::factory()->administrator()->create();
    $section = Section::factory()->create();
    $other = Section::factory()->create();
    $data = ['student_number' => 'SECTIONED', 'first_name' => 'Pat', 'last_name' => 'Lee', 'section_id' => $section->id];

    $this->actingAs($admin)->post(route('students.store'), $data)->assertSessionHasNoErrors();
    $student = Student::where('student_number', 'SECTIONED')->firstOrFail();
    $this->actingAs($admin)->get(route('students.index', ['section_id' => $section->id]))
        ->assertSee('SECTIONED')->assertSee($section->yearLevel->name)->assertSee($section->name);
    $this->actingAs($admin)->put(route('students.update', $student), [...$data, 'section_id' => $other->id])->assertSessionHasNoErrors();
    $this->actingAs($admin)->get(route('students.index', ['section_id' => $section->id]))->assertDontSee('SECTIONED');
    $this->actingAs($admin)->put(route('students.update', $student), [...$data, 'section_id' => 999999])->assertSessionHasErrors('section_id');
    expect($student->fresh()->section_id)->toBe($other->id);
});

test('administrators can change a student password while preserving first-login requirements', function () {
    $admin = User::factory()->administrator()->create();
    $student = Student::factory()->create(['student_number' => 'STUDENT-123']);
    $data = ['student_number' => $student->student_number, 'first_name' => $student->first_name, 'last_name' => $student->last_name];

    $this->actingAs($admin)->get(route('students.edit', $student))->assertSee('Change student password');
    $this->put(route('students.update', $student), [...$data, 'password' => 'temporary-pass', 'password_confirmation' => 'temporary-pass'])
        ->assertSessionHasNoErrors()->assertRedirect(route('students.index'));
    expect(Hash::check('temporary-pass', $student->fresh()->password))->toBeTrue()
        ->and($student->fresh()->must_change_password)->toBeTrue();

    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $student->student_number, 'password' => $student->student_number])->assertSessionHasErrors('email');
    $this->post(route('login'), ['email' => $student->student_number, 'password' => 'temporary-pass'])->assertRedirect(route('student.password'));
    $this->get(route('student.scores'))->assertRedirect(route('student.password'));
    $this->post(route('student.password.update'), ['password' => 'student-new-pass', 'password_confirmation' => 'student-new-pass'])
        ->assertRedirect(route('student.scores'));

    $this->actingAs($admin)->put(route('students.update', $student), [...$data, 'password' => 'another-pass', 'password_confirmation' => 'another-pass'])
        ->assertSessionHasNoErrors();
    expect($student->fresh()->must_change_password)->toBeFalse();
    $this->get(route('student.scores'))->assertRedirect(route('login'));
    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $student->student_number, 'password' => 'another-pass'])->assertRedirect(route('student.scores'));
});

test('student password changes require administrator access and valid confirmation', function () {
    $student = Student::factory()->create(['student_number' => 'STUDENT-456']);
    $data = ['student_number' => $student->student_number, 'first_name' => $student->first_name, 'last_name' => $student->last_name];
    $this->put(route('students.update', $student), [...$data, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
        ->assertRedirect(route('login'));
    $this->actingAs(User::factory()->teacher()->create())
        ->put(route('students.update', $student), [...$data, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
        ->assertForbidden();

    $this->actingAs(User::factory()->administrator()->create());
    foreach ([
        ['password' => 'short', 'password_confirmation' => 'short'],
        ['password' => 'new-password', 'password_confirmation' => 'different'],
        ['password' => $student->student_number, 'password_confirmation' => $student->student_number],
        ['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)],
        ['password' => "password\0", 'password_confirmation' => "password\0"],
    ] as $password) {
        $this->put(route('students.update', $student), [...$data, ...$password])->assertSessionHasErrors('password');
    }
    expect($student->fresh()->password)->toBeNull();
    $this->put(route('students.update', $student), $data)->assertSessionHasNoErrors();
    expect($student->fresh()->password)->toBeNull();
});

test('first-login state is retained when migrating existing student accounts', function () {
    $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_08_112627_add_must_change_password_to_students_table.php');
    $migration->down();
    $new = Student::factory()->create();
    $existing = Student::factory()->create();
    $existing->password = Hash::make('existing-password');
    $existing->save();
    $migration->up();

    expect($new->fresh()->must_change_password)->toBeTrue()
        ->and($existing->fresh()->must_change_password)->toBeFalse();
});
