<?php

use App\Models\ClassRecord;
use App\Models\Course;
use App\Models\Department;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Models\YearLevel;
use Illuminate\Support\Facades\DB;

test('teachers create their own class records with valid academic selections', function () {
    $department = Department::factory()->create();
    $teacher = User::factory()->teacher()->create(['department_id' => $department->id]);
    $other = User::factory()->teacher()->create();
    $template = ClassRecord::factory()->make();
    $data = $template->only(['academic_year_id', 'semester_id', 'subject_id', 'section_id']);
    $data['subject_id'] = Subject::factory()->create(['department_id' => $department->id])->id;
    $data['section_id'] = Section::factory()->create(['department_id' => $department->id])->id;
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

test('class records display enrolled student counts including archived students', function () {
    $teacher = User::factory()->teacher()->create();
    $record = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    $emptyRecord = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    $activeStudent = Student::factory()->create();
    $archivedStudent = Student::factory()->create();
    $record->students()->attach([$activeStudent->id, $archivedStudent->id]);
    $archivedStudent->delete();

    $this->actingAs($teacher)->get(route('class-records.index', ['academic_year_id' => '', 'semester_id' => '']))
        ->assertOk()
        ->assertViewHas('records', function ($records) use ($record, $emptyRecord) {
            $recordsById = $records->getCollection()->keyBy('id');

            return $recordsById[$record->id]->students_count === 2
                && $recordsById[$emptyRecord->id]->students_count === 0;
        })
        ->assertSee('text-slate-700">2</span>', false)
        ->assertSee('text-slate-700">0</span>', false);
});

test('class record student search matches names and student numbers within that class', function () {
    $record = ClassRecord::factory()->create();
    $matchingStudent = Student::factory()->create([
        'student_number' => 'LOOKUP-123',
        'first_name' => 'Taylor',
        'last_name' => 'Rivera',
    ]);
    $otherStudent = Student::factory()->create(['student_number' => 'UNRELATED-456']);
    $outsideStudent = Student::factory()->create(['student_number' => 'LOOKUP-OUTSIDE']);
    $record->students()->attach([$matchingStudent->id, $otherStudent->id]);
    ClassRecord::factory()->create()->students()->attach($outsideStudent);

    foreach (['LOOKUP-123', 'Rivera'] as $search) {
        $this->actingAs($record->teacher)->get(route('class-records.show', [$record, 'search' => $search]))
            ->assertOk()
            ->assertViewHas('students', fn ($students) => $students->total() === 1
                && $students->first()->is($matchingStudent))
            ->assertSee($search);
    }

    $this->actingAs($record->teacher)->get(route('class-records.show', [$record, 'search' => 'no-match']))
        ->assertOk()
        ->assertSee('No students match your search.')
        ->assertDontSee('UNRELATED-456');
});

test('class record filters combine subject search and subject selection with section, academic year and semester', function () {
    $teacher = User::factory()->teacher()->create();
    $record = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    $record->subject->update(['code' => 'UNIQUE-101', 'title' => 'Distinctive Mathematics']);
    $other = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    $otherTeacher = ClassRecord::factory()->create([
        'subject_id' => $record->subject_id,
        'section_id' => $record->section_id,
        'academic_year_id' => $record->academic_year_id,
        'semester_id' => $record->semester_id,
    ]);

    foreach ([
        ['search' => 'UNIQUE-101'],
        ['search' => 'Distinctive'],
        ['subject_id' => $record->subject_id],
        ['section_id' => $record->section_id],
        ['academic_year_id' => $record->academic_year_id],
        ['semester_id' => $record->semester_id],
        [
            'search' => 'UNIQUE',
            'section_id' => $record->section_id,
            'academic_year_id' => $record->academic_year_id,
            'semester_id' => $record->semester_id,
        ],
    ] as $filters) {
        $this->actingAs($teacher)->get(route('class-records.index', [...['academic_year_id' => '', 'semester_id' => ''], ...$filters]))
            ->assertOk()
            ->assertViewHas('records', fn ($records) => $records->modelKeys() === [$record->id]);
    }

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('class-records.index', ['search' => 'UNIQUE', 'academic_year_id' => '', 'semester_id' => '']))
        ->assertOk()
        ->assertViewHas('records', fn ($records) => $records->modelKeys() === [$record->id, $otherTeacher->id]);
    $this->actingAs($teacher)->get(route('class-records.index', ['academic_year_id' => '', 'semester_id' => '']))
        ->assertViewHas('records', fn ($records) => $records->count() === 2
            && collect($records->modelKeys())->sort()->values()->all() === collect([$other->id, $record->id])->sort()->values()->all());
});

test('class record filters are retained in pagination links and invalid filters are rejected', function () {
    $teacher = User::factory()->teacher()->create();
    $record = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    ClassRecord::factory()->count(20)->create([
        'teacher_id' => $teacher->id,
        'section_id' => $record->section_id,
        'academic_year_id' => $record->academic_year_id,
        'semester_id' => $record->semester_id,
    ]);

    $this->actingAs($teacher)->get(route('class-records.index', ['section_id' => $record->section_id]))
        ->assertOk()
        ->assertViewHas('records', fn ($records) => str_contains($records->url(2), 'section_id='.$record->section_id));

    $this->actingAs($teacher)->from(route('class-records.index'))
        ->get(route('class-records.index', ['semester_id' => 'invalid']))
        ->assertRedirect(route('class-records.index'))
        ->assertSessionHasErrors('semester_id');
    $this->actingAs($teacher)->from(route('class-records.index'))
        ->get(route('class-records.index', ['subject_id' => 'invalid']))
        ->assertRedirect(route('class-records.index'))
        ->assertSessionHasErrors('subject_id');
});

test('class records and section dropdowns follow course year and section hierarchy', function () {
    $course = Course::factory()->create();
    $subject = Subject::factory()->create();
    $teacher = User::factory()->teacher()->create();
    $sections = [];
    foreach (['4th Year' => ['A'], '3rd Year' => ['A'], '2nd Year' => ['A', 'Z'], '1st Year' => ['Z', 'A']] as $yearName => $names) {
        $year = YearLevel::factory()->create(['name' => $yearName]);
        foreach ($names as $name) {
            $sections[$yearName.$name] = Section::factory()->create([
                'course_id' => $course->id,
                'year_level_id' => $year->id,
                'name' => $name,
            ]);
        }
    }
    $hierarchyOrder = ['1st YearA', '1st YearZ', '2nd YearA', '2nd YearZ', '3rd YearA', '4th YearA'];
    $labels = array_map(fn ($key) => $sections[$key]->label(), $hierarchyOrder);
    $recordIds = [];
    foreach (array_reverse($hierarchyOrder) as $key) {
        $record = ClassRecord::factory()->create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'section_id' => $sections[$key]->id,
        ]);
        $recordIds[$key] = $record->id;
    }
    $admin = User::factory()->administrator()->create();
    $student = Student::factory()->create();

    $this->actingAs($teacher)->get(route('class-records.index', ['academic_year_id' => '', 'semester_id' => '']))
        ->assertOk()
        ->assertViewHas('records', fn ($records) => $records->modelKeys() === array_map(fn ($key) => $recordIds[$key], $hierarchyOrder));
    foreach (['class-records.index', 'class-records.create'] as $route) {
        $this->actingAs($teacher)->get(route($route))->assertOk()->assertSeeInOrder($labels);
    }
    foreach (['students.index', 'students.create', 'students.import'] as $route) {
        $this->actingAs($admin)->get(route($route))->assertOk()->assertSeeInOrder($labels);
    }
    $this->actingAs($admin)->get(route('students.edit', $student))->assertOk()->assertSeeInOrder($labels);
});

test('class records default to the current period and allow historical or all periods', function () {
    $teacher = User::factory()->teacher()->create();
    $current = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    $past = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    $otherSemester = ClassRecord::factory()->create([
        'teacher_id' => $teacher->id,
        'academic_year_id' => $current->academic_year_id,
    ]);
    ClassRecord::factory()->create([
        'academic_year_id' => $past->academic_year_id,
        'semester_id' => $past->semester_id,
    ]);
    DB::table('current_academic_period')->where('id', 1)->update([
        'academic_year_id' => $current->academic_year_id,
        'semester_id' => $current->semester_id,
    ]);

    $this->actingAs($teacher)->get(route('class-records.index'))
        ->assertOk()
        ->assertViewHas('records', fn ($records) => $records->modelKeys() === [$current->id])
        ->assertViewHas('filters', fn ($filters) => $filters['academic_year_id'] === $current->academic_year_id
            && $filters['semester_id'] === $current->semester_id);
    $this->actingAs($teacher)->get(route('class-records.index', [
        'academic_year_id' => $past->academic_year_id,
        'semester_id' => $past->semester_id,
    ]))->assertOk()->assertViewHas('records', fn ($records) => $records->modelKeys() === [$past->id]);
    $this->actingAs($teacher)->get(route('class-records.index', [
        'academic_year_id' => $current->academic_year_id,
        'semester_id' => '',
    ]))->assertOk()->assertViewHas('records', fn ($records) => collect($records->modelKeys())->sort()->values()->all()
        === collect([$current->id, $otherSemester->id])->sort()->values()->all());
    $this->actingAs($teacher)->get(route('class-records.index', ['academic_year_id' => '', 'semester_id' => '']))
        ->assertOk()->assertViewHas('records', fn ($records) => $records->count() === 3);
    $this->actingAs($teacher)->get(route('class-records.show', $past))->assertOk();
});

test('an unset current period is explained and historical records remain accessible', function () {
    $record = ClassRecord::factory()->create();

    $this->actingAs($record->teacher)->get(route('class-records.index'))
        ->assertOk()
        ->assertSee('The current academic period has not been set')
        ->assertSee('Not set by an administrator')
        ->assertViewHas('records', fn ($records) => $records->isEmpty());
    $this->actingAs($record->teacher)->get(route('class-records.index', ['academic_year_id' => '', 'semester_id' => '']))
        ->assertOk()->assertViewHas('records', fn ($records) => $records->modelKeys() === [$record->id]);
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
