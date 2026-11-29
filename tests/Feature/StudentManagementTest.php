<?php

use App\Models\Section;
use App\Models\Student;
use App\Models\User;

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
