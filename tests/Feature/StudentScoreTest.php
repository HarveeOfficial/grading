<?php

use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use App\Models\GradingTemplate;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\User;

function scoreFixture(): array
{
    $record = ClassRecord::factory()->create();
    $student = Student::factory()->create(['section_id' => $record->section_id, 'student_number' => 'STUDENT-01']);
    $record->students()->attach($student);
    $template = GradingTemplate::factory()->create(['class_record_id' => $record->id]);
    $midterm = GradingPeriod::factory()->create(['grading_template_id' => $template->id, 'name' => 'midterm']);
    $final = GradingPeriod::factory()->create(['grading_template_id' => $template->id, 'name' => 'final']);
    $midComponent = GradingComponent::factory()->create(['grading_period_id' => $midterm->id, 'name' => 'Quizzes', 'weight' => 30]);
    $finalComponent = GradingComponent::factory()->create(['grading_period_id' => $final->id, 'name' => 'Exam', 'weight' => 30]);
    $midActivity = AssessmentActivity::factory()->create(['grading_component_id' => $midComponent->id, 'name' => 'Quiz 1', 'maximum' => 10]);
    $finalActivity = AssessmentActivity::factory()->create(['grading_component_id' => $finalComponent->id, 'name' => 'Final exam', 'maximum' => 10]);

    return compact('record', 'student', 'midterm', 'final', 'midComponent', 'finalComponent', 'midActivity', 'finalActivity');
}

test('scores are saved by activity and grades are calculated from both periods', function () {
    extract(scoreFixture());
    $this->actingAs($record->teacher)->get(route('scores.index', $record))
        ->assertOk()->assertSee('STUDENT-01')->assertSee('Quiz 1')->assertSee('Final exam')->assertSee('INC');
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])
        ->assertOk()->assertJsonPath('grades.periods.midterm.grade', 57.5)
        ->assertJsonPath('grades.periods.final.status', 'INC')->assertJsonPath('grades.overall.remark', 'INC');
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $finalActivity]), ['score' => '8'])
        ->assertOk()->assertJsonPath('grades.periods.final.grade', 62)
        ->assertJsonPath('grades.overall.grade', 59.75)->assertJsonPath('grades.overall.remark', 'Failed');
    $this->assertDatabaseCount('student_scores', 2);
    $this->assertDatabaseCount('score_changes', 2);
    $this->actingAs($record->teacher)->get(route('scores.index', $record))->assertOk()->assertSee('57.5')->assertSee('59.75')->assertSee('Failed');
});

test('zero blank and edits are distinct and each real change is audited', function () {
    extract(scoreFixture());
    $url = route('scores.store', [$record, $student, $midActivity]);
    $teacher = $record->teacher;
    $this->actingAs($teacher)->postJson($url, ['score' => null])->assertOk();
    $this->assertDatabaseCount('student_scores', 0);
    $this->actingAs($teacher)->postJson($url, ['score' => '0'])->assertOk()->assertJsonPath('grades.periods.midterm.grade', 50);
    $this->actingAs($teacher)->postJson($url, ['score' => '0.000000'])->assertOk();
    $this->actingAs($teacher)->postJson($url, ['score' => '5.125001'])->assertOk();
    $this->actingAs($teacher)->postJson($url, ['score' => null])->assertOk()->assertJsonPath('grades.periods.midterm.status', 'INC');
    $score = StudentScore::firstOrFail();
    expect($score->value)->toBeNull();
    $changes = $score->changes()->orderBy('id')->get();
    expect($changes)->toHaveCount(3)
        ->and($changes[0]->old_value)->toBeNull()->and($changes[0]->new_value)->toBe('0.000000')
        ->and($changes[1]->old_value)->toBe('0.000000')->and($changes[1]->new_value)->toBe('5.125001')
        ->and($changes[2]->old_value)->toBe('5.125001')->and($changes[2]->new_value)->toBeNull()
        ->and($changes[2]->user_id)->toBe($teacher->id);
    $this->actingAs($teacher)->get(route('scores.history', $record))
        ->assertOk()->assertSee('STUDENT-01')->assertSee('Quiz 1')->assertSee('5.125001')->assertSee($teacher->name);
});

test('score validation enforces maximum precision and negative-score settings', function () {
    extract(scoreFixture());
    $url = route('scores.store', [$record, $student, $midActivity]);
    foreach (['-1', '10.000001', '1.1234567', 'not-a-number', '10000000000'] as $value) {
        $this->actingAs($record->teacher)->postJson($url, ['score' => $value])->assertUnprocessable()->assertJsonValidationErrors('score');
    }
    $this->actingAs($record->teacher)->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('score');
    $this->assertDatabaseCount('student_scores', 0);
    $midActivity->update(['allow_negative' => true]);
    $this->actingAs($record->teacher)->postJson($url, ['score' => '-1.000001'])->assertOk();
    $this->assertDatabaseCount('score_changes', 1);
});

test('scores compare correctly with a very small activity maximum', function () {
    extract(scoreFixture());
    $midActivity->update(['maximum' => '0.000002']);
    $url = route('scores.store', [$record, $student, $midActivity]);
    $this->actingAs($record->teacher)->postJson($url, ['score' => '0.000002'])->assertOk()
        ->assertJsonPath('grades.periods.midterm.grade', 65);
    $this->actingAs($record->teacher)->postJson($url, ['score' => '0.000003'])->assertUnprocessable();
    $this->actingAs($record->teacher)->put(route('grading.activities.update', [$record, $midterm, $midComponent, $midActivity]), [
        'name' => 'Quiz', 'maximum' => '0.000001', 'allow_negative' => 0, 'include_in_raw' => 1, 'include_in_maximum' => 1,
    ])->assertSessionHasErrors('maximum');
});

test('only owners can edit scores and only enrolled students and matching activities are accepted', function () {
    extract(scoreFixture());
    $other = User::factory()->teacher()->create();
    $admin = User::factory()->administrator()->create();
    $outsider = Student::factory()->create();
    $foreignActivity = AssessmentActivity::factory()->create();
    $url = route('scores.store', [$record, $student, $midActivity]);
    $this->actingAs($other)->get(route('scores.index', $record))->assertNotFound();
    $this->actingAs($other)->get(route('scores.history', $record))->assertNotFound();
    $this->actingAs($other)->postJson($url, ['score' => '5'])->assertNotFound();
    $this->actingAs($admin)->get(route('scores.index', $record))->assertOk()->assertSee('STUDENT-01')->assertDontSee('name="score"', false);
    $this->actingAs($admin)->postJson($url, ['score' => '5'])->assertNotFound();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $outsider, $midActivity]), ['score' => '5'])->assertNotFound();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $foreignActivity]), ['score' => '5'])->assertNotFound();
    $this->assertDatabaseCount('student_scores', 0);
    $this->assertDatabaseCount('score_changes', 0);
});

test('score history protects enrollments and activities and prevents incompatible configuration edits', function () {
    extract(scoreFixture());
    $teacher = $record->teacher;
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '8'])->assertOk();
    $activityUrl = route('grading.activities.update', [$record, $midterm, $midComponent, $midActivity]);
    $data = ['name' => 'Quiz 1', 'maximum' => '7', 'allow_negative' => '0', 'include_in_raw' => '1', 'include_in_maximum' => '1'];
    $this->actingAs($teacher)->put($activityUrl, $data)->assertSessionHasErrors('maximum');
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => null])->assertOk();
    $this->actingAs($teacher)->delete(route('grading.activities.destroy', [$record, $midterm, $midComponent, $midActivity]))->assertSessionHas('error');
    $this->actingAs($teacher)->delete(route('grading.components.destroy', [$record, $midterm, $midComponent]))->assertSessionHas('error');
    $this->actingAs($teacher)->delete(route('class-records.students.destroy', [$record, $student]))->assertSessionHas('error');
    $this->assertDatabaseHas('assessment_activities', ['id' => $midActivity->id]);
    $this->assertDatabaseHas('class_record_students', ['class_record_id' => $record->id, 'student_id' => $student->id]);
    $this->assertDatabaseCount('score_changes', 2);
});

test('negative score configuration cannot be disabled while a negative score exists', function () {
    extract(scoreFixture());
    $midActivity->update(['allow_negative' => true]);
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '-1'])->assertOk();
    $this->actingAs($record->teacher)->put(route('grading.activities.update', [$record, $midterm, $midComponent, $midActivity]), [
        'name' => 'Quiz', 'maximum' => '10', 'allow_negative' => '0', 'include_in_raw' => '1', 'include_in_maximum' => '1',
    ])->assertSessionHasErrors('allow_negative');
    expect($midActivity->fresh()->allow_negative)->toBeTrue();
});

test('configuration changes are reflected in grades and unconfigured periods are explicit', function () {
    extract(scoreFixture());
    $teacher = $record->teacher;
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])->assertOk();
    $this->actingAs($teacher)->put(route('grading.components.update', [$record, $midterm, $midComponent]), ['name' => 'Quizzes', 'weight' => '40'])
        ->assertSessionHasNoErrors();
    $this->actingAs($teacher)->get(route('scores.index', $record))->assertSee('60');
    $this->actingAs($teacher)->delete(route('grading.activities.destroy', [$record, $final, $finalComponent, $finalActivity]))->assertSessionHasNoErrors();
    $this->actingAs($teacher)->get(route('scores.index', $record))->assertSee('Not configured');
});

test('persisted scores reproduce the workbook-derived calculation without intermediate rounding', function () {
    extract(scoreFixture());
    $midComponent->delete();
    $finalComponent->delete();
    $inputs = [
        [$midterm, 30, 70, 36], [$midterm, 10, 15, 12], [$midterm, 15, 20, 20], [$midterm, 45, 50, 37],
        [$final, 30, 30, 30], [$final, 10, 6, 3], [$final, 15, 10, 10], [$final, 45, 100, 0],
    ];
    foreach ($inputs as [$period, $weight, $maximum, $score]) {
        $component = GradingComponent::factory()->create(['grading_period_id' => $period->id, 'weight' => $weight]);
        $activity = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'maximum' => $maximum]);
        $response = $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $activity]), ['score' => (string) $score]);
        $response->assertOk();
    }
    expect($response->json('grades.periods.midterm.grade'))->toEqualWithDelta(85.864285714285714, 0.000000000001)
        ->and($response->json('grades.periods.final.grade'))->toEqualWithDelta(75.0, 0.000000000001)
        ->and($response->json('grades.overall.grade'))->toEqualWithDelta(80.43214285714285, 0.000000000001)
        ->and($response->json('grades.overall.remark'))->toBe('Passed');
});

test('persisted score results use the unrounded passing threshold', function () {
    extract(scoreFixture());
    $midComponent->update(['weight' => 49]);
    $finalComponent->update(['weight' => 49]);
    $teacher = $record->teacher;
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '10'])->assertOk();
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $finalActivity]), ['score' => '10'])->assertOk()
        ->assertJsonPath('grades.overall.grade', 74.5)->assertJsonPath('grades.overall.remark', 'Passed');
    $response = $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $finalActivity]), ['score' => '9.999999'])->assertOk();
    expect($response->json('grades.overall.grade'))->toBeLessThan(74.5)
        ->and($response->json('grades.overall.remark'))->toBe('Failed');
});

test('configured exclusions are used when calculating persisted scores', function () {
    extract(scoreFixture());
    $excluded = AssessmentActivity::factory()->create([
        'grading_component_id' => $midComponent->id, 'maximum' => 3, 'include_in_raw' => false, 'include_in_maximum' => true,
    ]);
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])->assertOk();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $excluded]), ['score' => '3'])
        ->assertOk()->assertJsonPath("grades.periods.midterm.components.{$midComponent->id}.raw", 5)
        ->assertJsonPath("grades.periods.midterm.components.{$midComponent->id}.maximum", 13);
});
