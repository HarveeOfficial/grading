<?php

use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use App\Models\GradingTemplate;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('students must change their initial password before viewing scores', function () {
    $student = Student::factory()->create(['student_number' => 'STUDENT-123']);

    $this->get(route('student.scores'))->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $student->student_number, 'password' => $student->student_number])
        ->assertRedirect(route('student.password'));
    $this->get(route('student.scores'))->assertRedirect(route('student.password'));
    $this->post(route('student.password.update'), ['password' => 'STUDENT-123', 'password_confirmation' => 'STUDENT-123'])
        ->assertSessionHasErrors('password');
    $this->post(route('student.password.update'), ['password' => 'new-password', 'password_confirmation' => 'wrong'])
        ->assertSessionHasErrors('password');
    $this->post(route('student.password.update'), ['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)])
        ->assertSessionHasErrors('password');
    $this->post(route('student.password.update'), ['password' => "password\0", 'password_confirmation' => "password\0"])
        ->assertSessionHasErrors('password');
    $this->post(route('student.password.update'), ['password' => 'new-password', 'password_confirmation' => 'new-password'])
        ->assertRedirect(route('student.scores'));

    expect(Hash::check('new-password', $student->fresh()->password))->toBeTrue();
    $this->get(route('student.scores'))->assertOk()->assertSee('You are not enrolled in any class records.');
    $this->post(route('student.logout'))->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $student->student_number, 'password' => $student->student_number])
        ->assertSessionHasErrors('email');
    $this->post(route('login'), ['email' => $student->student_number, 'password' => 'new-password'])
        ->assertRedirect(route('student.scores'));
});

test('the portal shows only the students own scores and identifies zero and missing scores', function () {
    $student = Student::factory()->create(['student_number' => 'STUDENT-111']);
    $other = Student::factory()->create(['student_number' => 'STUDENT-222']);
    $record = ClassRecord::factory()->create();
    $record->students()->attach([$student->id, $other->id]);
    $template = GradingTemplate::factory()->create(['class_record_id' => $record->id]);
    GradingPeriod::factory()->create(['grading_template_id' => $template->id, 'name' => 'final']);
    $period = GradingPeriod::factory()->create(['grading_template_id' => $template->id, 'name' => 'midterm']);
    $component = GradingComponent::factory()->create(['grading_period_id' => $period->id, 'name' => 'Quizzes']);
    $examComponent = GradingComponent::factory()->create(['grading_period_id' => $period->id, 'name' => 'Exams']);
    $zero = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'name' => 'Zero quiz']);
    $missing = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'name' => 'Missing quiz']);
    $absent = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'name' => 'Absent score']);
    $exam = AssessmentActivity::factory()->create(['grading_component_id' => $examComponent->id, 'name' => 'Midterm exam']);
    $enrollment = DB::table('class_record_students')->where('class_record_id', $record->id)->where('student_id', $student->id)->value('id');
    $otherEnrollment = DB::table('class_record_students')->where('class_record_id', $record->id)->where('student_id', $other->id)->value('id');
    StudentScore::factory()->create(['class_record_student_id' => $enrollment, 'assessment_activity_id' => $zero->id, 'value' => 0]);
    $missingScore = StudentScore::factory()->create(['class_record_student_id' => $enrollment, 'assessment_activity_id' => $missing->id, 'value' => null]);
    StudentScore::factory()->create(['class_record_student_id' => $enrollment, 'assessment_activity_id' => $exam->id, 'value' => 15]);
    StudentScore::factory()->create(['class_record_student_id' => $otherEnrollment, 'assessment_activity_id' => $missing->id, 'value' => 17]);
    $otherRecord = ClassRecord::factory()->create();
    $otherRecord->students()->attach($other);
    $otherRecord->subject->update(['code' => 'PRIVATE-SUBJECT']);

    $this->post(route('login'), ['email' => $student->student_number, 'password' => $student->student_number]);
    $this->post(route('student.password.update'), ['password' => 'new-password', 'password_confirmation' => 'new-password']);
    $response = $this->get(route('student.scores'))->assertOk()
        ->assertSee($record->subject->code)->assertSee('Zero quiz')->assertSee('Missing quiz')->assertSee('Midterm exam')
        ->assertSee('>0</span>', false)->assertSee('>Missing</span>', false)->assertDontSee(' / 20')
        ->assertSee('role="tablist" aria-label="Assessment components"', false)
        ->assertSee('id="student-component-tab-'.$record->id.'-midterm-'.$component->id.'"', false)
        ->assertSee('id="student-component-tab-'.$record->id.'-midterm-'.$examComponent->id.'"', false)
        ->assertSee('id="student-component-panel-'.$record->id.'-midterm-'.$component->id.'"', false)
        ->assertSee('2 missing scores')->assertSeeInOrder(['Midterm', 'Final'])
        ->assertDontSee($other->student_number)->assertDontSee('PRIVATE-SUBJECT')->assertDontSee('17 / 20');
    $response->assertViewHas('classes', fn ($classes) => $classes->count() === 1
        && $classes->first()['grade']['periods']['midterm']['missing']);

    $missingScore->value = 7;
    $missingScore->save();
    StudentScore::factory()->create(['class_record_student_id' => $enrollment, 'assessment_activity_id' => $absent->id, 'value' => 3]);
    $this->get(route('student.scores'))->assertOk()->assertSee('No missing scores')->assertDontSee('2 missing scores');
});

test('student sessions are invalidated when the password changes or the student is archived', function () {
    $student = Student::factory()->create(['student_number' => 'STUDENT-333']);
    $this->post(route('login'), ['email' => $student->student_number, 'password' => $student->student_number]);
    DB::table('students')->where('id', $student->id)->update(['password' => Hash::make('changed-elsewhere')]);
    $this->get(route('student.password'))->assertRedirect(route('login'));

    $this->post(route('login'), ['email' => $student->student_number, 'password' => 'changed-elsewhere']);
    $student->delete();
    $this->get(route('student.scores'))->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $student->student_number, 'password' => 'changed-elsewhere'])
        ->assertSessionHasErrors('email');
});

test('student authentication is separate from teacher authentication and login is throttled', function () {
    $student = Student::factory()->create(['student_number' => 'STUDENT-444']);
    $this->actingAs(User::factory()->teacher()->create())
        ->get(route('student.scores'))->assertRedirect(route('login'));
    $this->post(route('logout'));

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login'), ['email' => $student->student_number, 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
    }
    $this->post(route('login'), ['email' => $student->student_number, 'password' => $student->student_number])
        ->assertSessionHasErrors('email');
    $this->assertGuest('student');
});

test('a student login does not grant access to teacher routes', function () {
    $student = Student::factory()->create(['student_number' => 'STUDENT-555']);
    $this->post(route('login'), ['email' => $student->student_number, 'password' => $student->student_number]);
    $this->post(route('student.password.update'), ['password' => 'new-password', 'password_confirmation' => 'new-password']);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('class-records.index'))->assertRedirect(route('login'));
});
