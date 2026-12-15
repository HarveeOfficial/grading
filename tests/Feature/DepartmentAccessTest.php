<?php

use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\Course;
use App\Models\Department;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use App\Models\GradingTemplate;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Models\User;
use App\Models\YearLevel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

test('department administrators can create subjects but cannot edit or delete subjects', function () {
    $admin = User::factory()->departmentAdmin()->create();
    $subject = Subject::factory()->create();
    $attributes = ['code' => 'DEPT101', 'title' => 'Department Subject', 'units' => '3.00'];

    $this->actingAs($admin)->get(route('academics.index', 'sections'))
        ->assertOk()->assertSee(route('academics.index', 'subjects'));
    $this->actingAs($admin)->get(route('academics.index', 'subjects'))
        ->assertOk()->assertDontSee(route('academics.edit', ['subjects', $subject->id]));
    $this->actingAs($admin)->get(route('academics.create', 'subjects'))->assertOk();
    $this->actingAs($admin)->post(route('academics.store', 'subjects'), $attributes)
        ->assertSessionHasNoErrors()->assertRedirect(route('academics.index', 'subjects'));
    $this->assertDatabaseHas('subjects', [...$attributes, 'department_id' => $admin->department_id]);

    $this->actingAs($admin)->get(route('academics.edit', ['subjects', $subject->id]))->assertForbidden();
    $this->actingAs($admin)->put(route('academics.update', ['subjects', $subject->id]), $attributes)->assertForbidden();
    $this->actingAs($admin)->delete(route('academics.destroy', ['subjects', $subject->id]))->assertForbidden();
    $this->actingAs($admin)->get(route('academics.index', 'semesters'))->assertForbidden();
    $this->actingAs(User::factory()->teacher()->create())
        ->post(route('academics.store', 'subjects'), $attributes)->assertForbidden();
});

test('subjects and new class records are restricted to their department', function () {
    $admin = User::factory()->departmentAdmin()->create();
    $other = User::factory()->departmentAdmin()->create();
    $teacher = User::factory()->teacher()->create(['department_id' => $admin->department_id]);
    $section = Section::factory()->create(['department_id' => $admin->department_id]);
    $own = Subject::factory()->create(['department_id' => $admin->department_id, 'code' => 'OWN101']);
    $foreign = Subject::factory()->create(['department_id' => $other->department_id, 'code' => 'PRIVATE101']);
    $unassigned = Subject::factory()->create(['code' => 'UNASSIGNED101']);
    $template = ClassRecord::factory()->create();

    $this->actingAs($admin)->get(route('academics.index', 'subjects'))
        ->assertOk()->assertSee('OWN101')->assertDontSee('PRIVATE101')->assertDontSee('UNASSIGNED101');
    foreach ([$admin, $teacher] as $user) {
        $this->actingAs($user)->get(route('class-records.create'))
            ->assertOk()->assertSee('OWN101')->assertDontSee('PRIVATE101')->assertDontSee('UNASSIGNED101');
    }

    $data = [
        'academic_year_id' => $template->academic_year_id, 'semester_id' => $template->semester_id,
        'subject_id' => $foreign->id, 'section_id' => $section->id, 'teacher_id' => $teacher->id,
    ];
    $this->actingAs($admin)->post(route('class-records.store'), $data)->assertSessionHasErrors('subject_id');
    $this->actingAs($teacher)->post(route('class-records.store'), $data)->assertSessionHasErrors('subject_id');
    $this->actingAs($teacher)->post(route('class-records.store'), [...$data, 'subject_id' => $unassigned->id])
        ->assertSessionHasErrors('subject_id');
    $this->actingAs($admin)->post(route('class-records.store'), [...$data, 'subject_id' => $own->id])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('academics.store', 'subjects'), [
        'code' => 'PRIVATE101', 'title' => 'Own subject', 'units' => '3.00',
        'department_id' => $other->department_id,
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('subjects', ['code' => 'PRIVATE101', 'department_id' => $admin->department_id]);
    $this->actingAs($admin)->post(route('academics.store', 'subjects'), [
        'code' => 'OWN101', 'title' => 'Duplicate', 'units' => '3.00',
    ])->assertSessionHasErrors('code');
});

test('only overall administrators manage departments and department administrators', function () {
    $admin = User::factory()->administrator()->create();
    $departmentAdmin = User::factory()->departmentAdmin()->create();
    $this->actingAs($departmentAdmin)->get(route('departments.index'))->assertForbidden();
    $this->actingAs($departmentAdmin)->get(route('department-admins.index'))->assertForbidden();
    $this->actingAs($departmentAdmin)->get(route('academics.index', 'academic-years'))->assertForbidden();
    $this->actingAs($admin)->post(route('departments.store'), ['name' => 'Engineering'])->assertRedirect();
    $department = Department::where('name', 'Engineering')->firstOrFail();
    $course = Course::factory()->create();
    $this->actingAs($admin)->post(route('department-admins.store'), [
        'name' => 'Admin', 'email' => 'dept@example.com', 'password' => 'password',
        'password_confirmation' => 'password', 'department_id' => $department->id,
    ])->assertSessionHasErrors('course_id');
    $this->actingAs($admin)->post(route('department-admins.store'), [
        'name' => 'Admin', 'email' => 'dept@example.com', 'password' => 'password',
        'password_confirmation' => 'password', 'department_id' => $department->id, 'course_id' => $course->id,
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => 'dept@example.com', 'role' => User::ROLE_DEPARTMENT_ADMIN, 'department_id' => $department->id, 'course_id' => $course->id]);
    $account = User::where('email', 'dept@example.com')->firstOrFail();
    $this->actingAs($admin)->get(route('department-admins.edit', $account))->assertOk();
    $this->actingAs($admin)->put(route('department-admins.update', $account), [
        'name' => 'Updated', 'email' => $account->email, 'department_id' => $department->id, 'course_id' => $course->id,
    ])->assertSessionHasNoErrors();
    $this->actingAs($admin)->delete(route('department-admins.destroy', $account))->assertRedirect();
    $this->assertDatabaseMissing('users', ['id' => $account->id]);
});

test('department administrators can only manage their own department resources', function () {
    $admin = User::factory()->departmentAdmin()->create();
    $other = Department::factory()->create();
    $teacher = User::factory()->teacher()->create(['department_id' => $admin->department_id]);
    $outsideTeacher = User::factory()->teacher()->create(['department_id' => $other->id]);
    $section = Section::factory()->create(['department_id' => $admin->department_id]);
    $outsideSection = Section::factory()->create(['department_id' => $other->id]);
    $student = Student::factory()->create(['department_id' => $other->id, 'section_id' => $outsideSection->id]);
    $record = ClassRecord::factory()->create(['teacher_id' => $teacher->id, 'section_id' => $section->id]);
    $outsideRecord = ClassRecord::factory()->create(['teacher_id' => $outsideTeacher->id, 'section_id' => $outsideSection->id]);

    $this->actingAs($admin)->get(route('teachers.index'))->assertSee($teacher->email)->assertDontSee($outsideTeacher->email);
    $this->actingAs($admin)->get(route('teachers.edit', $outsideTeacher))->assertNotFound();
    $this->actingAs($admin)->delete(route('students.destroy', $student))->assertNotFound();
    $this->actingAs($admin)->get(route('academics.edit', ['sections', $outsideSection->id]))->assertNotFound();
    $this->actingAs($admin)->get(route('class-records.show', $record))->assertOk();
    $this->actingAs($admin)->get(route('class-records.show', $outsideRecord))->assertNotFound();
    $this->actingAs($admin)->post(route('class-records.students.section', $record))->assertRedirect();
    $this->actingAs($admin)->post(route('class-records.store'), [
        'academic_year_id' => $record->academic_year_id, 'semester_id' => $record->semester_id,
        'subject_id' => $record->subject_id, 'section_id' => $outsideSection->id, 'teacher_id' => $outsideTeacher->id,
    ])->assertSessionHasErrors(['section_id', 'teacher_id']);
    $this->actingAs($teacher)->get(route('class-records.show', $outsideRecord))->assertNotFound();
});

test('department administrators create class records for their own teachers', function () {
    $admin = User::factory()->departmentAdmin()->create();
    $teacher = User::factory()->teacher()->create(['department_id' => $admin->department_id]);
    $section = Section::factory()->create(['department_id' => $admin->department_id]);
    $template = ClassRecord::factory()->create();
    $subject = Subject::factory()->create(['department_id' => $admin->department_id]);

    $this->actingAs($admin)->post(route('class-records.store'), [
        'academic_year_id' => $template->academic_year_id, 'semester_id' => $template->semester_id,
        'subject_id' => $subject->id, 'section_id' => $section->id, 'teacher_id' => $teacher->id,
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('class_records', ['section_id' => $section->id, 'teacher_id' => $teacher->id]);
});

test('department administrators assign their department and cannot select foreign sections', function () {
    $admin = User::factory()->departmentAdmin()->create();
    $foreignSection = Section::factory()->create(['department_id' => Department::factory()]);
    $this->actingAs($admin)->post(route('teachers.store'), [
        'name' => 'Teacher', 'email' => 'teacher@example.com', 'password' => 'password',
        'password_confirmation' => 'password', 'department_id' => $foreignSection->department_id,
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => 'teacher@example.com', 'department_id' => $admin->department_id]);

    $data = ['student_number' => 'DEPT-101', 'first_name' => 'First', 'last_name' => 'Last'];
    $this->actingAs($admin)->post(route('students.store'), [...$data, 'section_id' => $foreignSection->id])
        ->assertSessionHasErrors('section_id');
    $this->actingAs($admin)->post(route('students.import.store'), ['section_id' => $foreignSection->id])
        ->assertSessionHasErrors('section_id');
    $this->actingAs($admin)->post(route('students.store'), $data)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('students', ['student_number' => 'DEPT-101', 'department_id' => $admin->department_id]);
});

test('sections use the department administrator assigned course and department', function () {
    $admin = User::factory()->departmentAdmin()->create();
    $otherDepartment = Department::factory()->create();
    $otherCourse = Course::factory()->create();
    $attributes = [
        'name' => 'A',
        'year_level_id' => YearLevel::factory()->create()->id,
    ];

    $this->actingAs($admin)->get(route('academics.create', 'sections'))
        ->assertOk()->assertSee($admin->course->name)
        ->assertDontSee('name="department_id"', false)->assertDontSee('name="course_id"', false);
    $this->actingAs($admin)->post(route('academics.store', 'sections'), [
        ...$attributes,
        'department_id' => $otherDepartment->id,
        'course_id' => $otherCourse->id,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('sections', [...$attributes, 'department_id' => $admin->department_id, 'course_id' => $admin->course_id]);
});

test('editing a section preserves its existing course', function () {
    $admin = User::factory()->departmentAdmin()->create();
    $section = Section::factory()->create(['department_id' => $admin->department_id]);

    $this->actingAs($admin)->get(route('academics.edit', ['sections', $section->id]))
        ->assertOk()->assertSee($section->course->name)->assertDontSee('name="course_id"', false);
    $this->actingAs($admin)->put(route('academics.update', ['sections', $section->id]), [
        'name' => 'Updated',
        'year_level_id' => $section->year_level_id,
        'course_id' => $admin->course_id,
    ])->assertSessionHasNoErrors();

    expect($section->fresh()->course_id)->toBe($section->course_id);
});

test('department administrators without a course cannot create sections', function () {
    $admin = User::factory()->departmentAdmin()->create(['course_id' => null]);

    $this->actingAs($admin)->get(route('academics.create', 'sections'))
        ->assertOk()->assertSee('No course assigned. Contact an overall administrator.');
    $this->actingAs($admin)->post(route('academics.store', 'sections'), [
        'name' => 'A',
        'year_level_id' => YearLevel::factory()->create()->id,
        'course_id' => Course::factory()->create()->id,
    ])->assertSessionHasErrors('course_id');
    $this->assertDatabaseCount('sections', 0);
});

test('transferring a teacher moves their class records without exposing or deleting former department students and scores', function () {
    $admin = User::factory()->administrator()->create();
    $oldDepartment = Department::factory()->create();
    $newDepartment = Department::factory()->create();
    $oldAdmin = User::factory()->departmentAdmin()->create(['department_id' => $oldDepartment->id]);
    $newAdmin = User::factory()->departmentAdmin()->create(['department_id' => $newDepartment->id]);
    $teacher = User::factory()->teacher()->create(['department_id' => $oldDepartment->id]);
    $otherTeacher = User::factory()->teacher()->create(['department_id' => $oldDepartment->id]);
    $section = Section::factory()->create(['department_id' => $oldDepartment->id]);
    $record = ClassRecord::factory()->create(['teacher_id' => $teacher->id, 'section_id' => $section->id]);
    $record->subject->update(['department_id' => $oldDepartment->id]);
    $secondRecord = ClassRecord::factory()->create(['teacher_id' => $teacher->id, 'section_id' => $section->id]);
    $otherRecord = ClassRecord::factory()->create(['teacher_id' => $otherTeacher->id, 'section_id' => $section->id]);
    $student = Student::factory()->create(['department_id' => $oldDepartment->id, 'section_id' => $section->id, 'student_number' => 'PRIVATE-TRANSFER']);
    $record->students()->attach($student);
    $template = GradingTemplate::factory()->create(['class_record_id' => $record->id]);
    $period = GradingPeriod::factory()->create(['grading_template_id' => $template->id]);
    $component = GradingComponent::factory()->create(['grading_period_id' => $period->id]);
    $activity = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'maximum' => 10]);
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $activity]), ['score' => 7])->assertOk();
    $enrollment = DB::table('class_record_students')->where('class_record_id', $record->id)->first();
    $score = StudentScore::where('class_record_student_id', $enrollment->id)->firstOrFail();

    $this->actingAs($admin)->put(route('teachers.update', $teacher), [
        'name' => $teacher->name, 'email' => $teacher->email, 'department_id' => $newDepartment->id,
    ])->assertSessionHasNoErrors();
    expect($teacher->fresh()->department_id)->toBe($newDepartment->id)
        ->and($record->fresh()->department_id)->toBe($newDepartment->id)
        ->and($secondRecord->fresh()->department_id)->toBe($newDepartment->id)
        ->and($otherRecord->fresh()->department_id)->toBe($oldDepartment->id)
        ->and($section->fresh()->department_id)->toBe($oldDepartment->id)
        ->and($student->fresh()->department_id)->toBe($oldDepartment->id);

    $this->actingAs($oldAdmin)->get(route('class-records.show', $record))->assertNotFound();
    $this->actingAs($oldAdmin)->get(route('class-records.show', $otherRecord))->assertOk();
    $this->actingAs($newAdmin)->get(route('class-records.index', ['academic_year_id' => '', 'semester_id' => '']))
        ->assertViewHas('records', fn ($records) => $records->firstWhere('id', $record->id)?->students_count === 0);
    $this->actingAs($newAdmin)->get(route('academics.index', 'subjects'))->assertDontSee($record->subject->code);
    $this->actingAs($newAdmin)->get(route('class-records.show', $record))->assertSee($record->subject->code);
    foreach (['class-records.show', 'scores.excel', 'scores.summary', 'scores.history'] as $route) {
        $this->actingAs($newAdmin)->get(route($route, $record))->assertOk()->assertDontSee('PRIVATE-TRANSFER');
        $this->actingAs($teacher->fresh())->get(route($route, $record))->assertOk()->assertDontSee('PRIVATE-TRANSFER');
    }
    $this->actingAs($admin)->get(route('scores.excel', $record))->assertOk()->assertSee('PRIVATE-TRANSFER');
    $this->actingAs($newAdmin)->get(route('grading.show', $record))
        ->assertOk()->assertSee('Grading configuration is locked')->assertDontSee('PRIVATE-TRANSFER');
    $this->actingAs($newAdmin)->postJson(route('scores.store', [$record, $student, $activity]), ['score' => 3])->assertNotFound();
    $this->actingAs($newAdmin)->delete(route('class-records.students.destroy', [$record, $student]))->assertNotFound();
    $this->actingAs($newAdmin)->delete(route('grading.activities.destroy', [$record, $period, $component, $activity]))->assertForbidden();
    $this->actingAs($newAdmin)->post(route('class-records.students.section', $record))->assertSessionHas('status', '0 student(s) enrolled from the current section.');
    $this->assertDatabaseHas('class_record_students', ['id' => $enrollment->id, 'student_id' => $student->id]);
    $this->assertDatabaseHas('student_scores', ['id' => $score->id, 'class_record_student_id' => $enrollment->id]);

    $this->actingAs($admin)->put(route('teachers.update', $teacher), [
        'name' => $teacher->name, 'email' => $teacher->email, 'department_id' => $oldDepartment->id,
    ])->assertSessionHasNoErrors();
    $this->actingAs($oldAdmin)->get(route('scores.excel', $record))->assertSee('PRIVATE-TRANSFER');
    expect($score->fresh()->value)->toBe('7.000000');
});

test('department administrators cannot transfer teachers through crafted requests', function () {
    $departmentAdmin = User::factory()->departmentAdmin()->create();
    $teacher = User::factory()->teacher()->create(['department_id' => $departmentAdmin->department_id]);
    $record = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    $otherDepartment = Department::factory()->create();

    $this->actingAs($departmentAdmin)->put(route('teachers.update', $teacher), [
        'name' => $teacher->name, 'email' => $teacher->email, 'department_id' => $otherDepartment->id,
    ])->assertSessionHasNoErrors();

    expect($teacher->fresh()->department_id)->toBe($departmentAdmin->department_id)
        ->and($record->fresh()->department_id)->toBe($departmentAdmin->department_id);
});

test('teacher and class record department updates roll back together on failure', function () {
    $admin = User::factory()->administrator()->create();
    $oldDepartment = Department::factory()->create();
    $newDepartment = Department::factory()->create();
    $teacher = User::factory()->teacher()->create(['department_id' => $oldDepartment->id]);
    $record = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    Event::listen('eloquent.updating: '.User::class, function (User $user) use ($teacher): void {
        if ($user->id === $teacher->id) {
            throw new RuntimeException('Simulated failure');
        }
    });

    try {
        $this->actingAs($admin)->put(route('teachers.update', $teacher), [
            'name' => 'Changed', 'email' => $teacher->email, 'department_id' => $newDepartment->id,
        ])->assertServerError();
    } finally {
        Event::forget('eloquent.updating: '.User::class);
    }

    expect($teacher->fresh()->department_id)->toBe($oldDepartment->id)
        ->and($teacher->fresh()->name)->toBe($teacher->name)
        ->and($record->fresh()->department_id)->toBe($oldDepartment->id);
});
