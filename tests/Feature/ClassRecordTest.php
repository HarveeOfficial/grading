<?php

use App\Models\ClassRecord;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;

test('teachers create their own class records with valid academic selections', function () {
    $teacher = User::factory()->teacher()->create();
    $other = User::factory()->teacher()->create();
    $template = ClassRecord::factory()->make();
    $data = $template->only(['academic_year_id', 'semester_id', 'subject_id', 'section_id']);
    $data['teacher_id'] = $other->id;

    $this->actingAs($teacher)->get(route('class-records.create'))->assertOk();
    $response = $this->actingAs($teacher)->post(route('class-records.store'), $data);
    $record = ClassRecord::firstOrFail();
    $response->assertRedirect(route('class-records.show', $record))->assertSessionHasNoErrors();
    expect($record->teacher_id)->toBe($teacher->id);
    $this->actingAs($teacher)->get(route('class-records.index'))->assertOk()->assertSee($record->subject->code);

    $this->actingAs($teacher)->post(route('class-records.store'), $data)->assertSessionHasErrors('section_id');
    $this->actingAs($teacher)->post(route('class-records.store'), [...$data, 'subject_id' => 999999])
        ->assertSessionHasErrors('subject_id');
    $this->assertDatabaseCount('class_records', 1);
});

test('teachers only see and modify their own class records while administrators can view all', function () {
    $owner = User::factory()->teacher()->create();
    $other = User::factory()->teacher()->create();
    $admin = User::factory()->administrator()->create();
    $record = ClassRecord::factory()->create(['teacher_id' => $owner->id]);
    $student = Student::factory()->create(['section_id' => $record->section_id, 'student_number' => 'PRIVATE-101']);
    $record->students()->attach($student);

    $this->actingAs($owner)->get(route('class-records.show', $record))->assertOk()->assertSee('PRIVATE-101');
    $this->actingAs($other)->get(route('class-records.index'))->assertOk()->assertDontSee($record->subject->code);
    $this->actingAs($other)->get(route('class-records.show', $record))->assertNotFound();
    $this->actingAs($other)->post(route('class-records.students.store', $record), ['student_number' => $student->student_number])->assertNotFound();
    $this->actingAs($other)->post(route('class-records.students.section', $record))->assertNotFound();
    $this->actingAs($other)->delete(route('class-records.students.destroy', [$record, $student]))->assertNotFound();
    $this->actingAs($admin)->get(route('class-records.show', $record))->assertOk()->assertSee('PRIVATE-101');
    $this->actingAs($admin)->post(route('class-records.students.section', $record))->assertNotFound();
    $this->actingAs($admin)->get(route('class-records.create'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('class-records.index'))->assertForbidden();
    $this->assertDatabaseHas('class_record_students', ['class_record_id' => $record->id, 'student_id' => $student->id]);
});

test('teachers enroll only active students from the matching current section and can remove them', function () {
    $record = ClassRecord::factory()->create();
    $student = Student::factory()->create(['section_id' => $record->section_id]);
    $wrongSection = Student::factory()->create(['section_id' => Section::factory()]);
    $archived = Student::factory()->create(['section_id' => $record->section_id]);
    $archived->delete();

    $this->actingAs($record->teacher)->get(route('class-records.show', $record))
        ->assertOk()->assertDontSee($student->student_number);
    foreach ([$wrongSection, $archived] as $ineligible) {
        $this->actingAs($record->teacher)->post(route('class-records.students.store', $record), ['student_number' => $ineligible->student_number])
            ->assertSessionHasErrors('student_number');
    }
    $this->actingAs($record->teacher)->post(route('class-records.students.store', $record), ['student_number' => $student->student_number])
        ->assertSessionHasNoErrors();
    $this->actingAs($record->teacher)->post(route('class-records.students.store', $record), ['student_number' => $student->student_number])
        ->assertSessionHasErrors('student_number');
    $this->assertDatabaseCount('class_record_students', 1);
    $this->actingAs($record->teacher)->delete(route('class-records.students.destroy', [$record, $student]))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('class_record_students', 0);
});

test('section enrollment skips duplicates and preserves past membership after transfers and archival', function () {
    $record = ClassRecord::factory()->create();
    $first = Student::factory()->create(['section_id' => $record->section_id, 'student_number' => 'FIRST']);
    $second = Student::factory()->create(['section_id' => $record->section_id, 'student_number' => 'SECOND']);
    $excluded = Student::factory()->create(['section_id' => $record->section_id, 'student_number' => 'ARCHIVED']);
    $excluded->delete();

    $this->actingAs($record->teacher)->post(route('class-records.students.section', $record))->assertSessionHas('status', '2 student(s) enrolled from the current section.');
    $this->actingAs($record->teacher)->post(route('class-records.students.section', $record))->assertSessionHas('status', '0 student(s) enrolled from the current section.');
    $first->update(['section_id' => Section::factory()->create()->id]);
    $second->delete();
    $this->actingAs($record->teacher)->get(route('class-records.show', $record))
        ->assertSee('FIRST')->assertSee('SECOND')->assertSee('Archived')->assertDontSee('ARCHIVED');
    $this->assertDatabaseCount('class_record_students', 2);
    $this->actingAs($record->teacher)->delete(route('class-records.students.destroy', [$record, $second->id]))->assertSessionHasNoErrors();
    $this->assertDatabaseCount('class_record_students', 1);
});

test('teacher accounts with class records cannot be deleted by administrators or their owners', function () {
    $record = ClassRecord::factory()->create();
    $teacher = $record->teacher;
    $admin = User::factory()->administrator()->create();

    $this->actingAs($admin)->delete(route('teachers.destroy', $teacher))->assertSessionHas('error');
    $this->actingAs($teacher)->from(route('profile.edit'))->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('profile.edit'))->assertSessionHasErrorsIn('userDeletion', 'password');
    $this->assertAuthenticatedAs($teacher);
    $this->assertDatabaseHas('users', ['id' => $teacher->id]);
    $this->assertDatabaseHas('class_records', ['id' => $record->id]);
});

test('academic entries used by class records and student sections cannot be deleted', function () {
    $record = ClassRecord::factory()->create();
    $studentSection = Section::factory()->create();
    Student::factory()->create(['section_id' => $studentSection->id]);
    $admin = User::factory()->administrator()->create();

    foreach ([
        ['subjects', $record->subject_id],
        ['academic-years', $record->academic_year_id],
        ['semesters', $record->semester_id],
        ['sections', $record->section_id],
        ['sections', $studentSection->id],
    ] as [$catalog, $id]) {
        $this->actingAs($admin)->delete(route('academics.destroy', [$catalog, $id]))->assertSessionHas('error');
    }
});
