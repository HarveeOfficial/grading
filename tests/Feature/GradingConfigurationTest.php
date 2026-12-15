<?php

use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\User;

test('teachers set up independent midterm and final configurations for their classes', function () {
    $record = ClassRecord::factory()->create();
    $other = ClassRecord::factory()->create(['teacher_id' => $record->teacher_id]);

    $this->actingAs($record->teacher)->get(route('grading.show', $record))
        ->assertOk()->assertSee('Set up midterm and final periods');
    $this->actingAs($record->teacher)->post(route('grading.store', $record))
        ->assertRedirect(route('grading.show', $record))->assertSessionHasNoErrors();
    $this->actingAs($record->teacher)->post(route('grading.store', $record))->assertSessionHas('status', 'Grading configuration already exists.');
    $this->actingAs($record->teacher)->post(route('grading.store', $other))->assertSessionHasNoErrors();

    expect($record->gradingPeriods()->pluck('name')->sort()->values()->all())->toBe(['final', 'midterm'])
        ->and($record->gradingTemplate->id)->not->toBe($other->gradingTemplate->id);
    $this->assertDatabaseCount('grading_templates', 2);
    $this->assertDatabaseCount('grading_periods', 4);
    $this->actingAs($record->teacher)->get(route('grading.show', $record))->assertOk()->assertSee('Midterm')->assertSee('Final');
});

test('only the owning teacher can change the class grading base', function () {
    $record = ClassRecord::factory()->create();
    $other = ClassRecord::factory()->create(['teacher_id' => $record->teacher_id]);
    $this->actingAs($record->teacher)->post(route('grading.store', $record));
    $this->actingAs($record->teacher)->post(route('grading.store', $other));

    expect((float) $record->gradingTemplate->base_grade)->toBe(50.0);
    $this->actingAs($record->teacher)->get(route('grading.show', $record))
        ->assertOk()->assertSee('id="base_grade"', false)->assertSee('step="1"', false)->assertSee('value="50"', false);
    $this->actingAs($record->teacher)->put(route('grading.update', $record), ['base_grade' => '60'])
        ->assertRedirect(route('grading.show', $record))->assertSessionHasNoErrors();
    expect((float) $record->gradingTemplate->fresh()->base_grade)->toBe(60.0)
        ->and((float) $other->gradingTemplate->base_grade)->toBe(50.0);

    foreach (['-1', '101', '60.5', 'invalid', ''] as $base) {
        $this->actingAs($record->teacher)->put(route('grading.update', $record), ['base_grade' => $base])
            ->assertSessionHasErrors('base_grade');
    }
    $this->actingAs($record->teacher)->from(route('grading.show', $record))
        ->put(route('grading.update', $record), ['base_grade' => ['invalid']])
        ->assertSessionHasErrors('base_grade');
    $this->actingAs($record->teacher)->get(route('grading.show', $record))->assertOk()->assertSee('base_grade');
    $this->actingAs(User::factory()->teacher()->create())
        ->put(route('grading.update', $record), ['base_grade' => 70])->assertNotFound();
    $this->actingAs(User::factory()->administrator()->create())
        ->put(route('grading.update', $record), ['base_grade' => 70])->assertNotFound();
    expect((float) $record->gradingTemplate->fresh()->base_grade)->toBe(60.0);

    $this->actingAs($record->teacher)->put(route('grading.update', $record), ['base_grade' => 100])
        ->assertSessionHasNoErrors();
    expect((float) $record->gradingTemplate->fresh()->base_grade)->toBe(100.0);
});

test('teachers create edit and delete components and activities', function () {
    $record = ClassRecord::factory()->create();
    $this->actingAs($record->teacher)->post(route('grading.store', $record));
    $period = $record->gradingPeriods()->where('name', GradingPeriod::MIDTERM)->firstOrFail();

    $this->actingAs($record->teacher)->get(route('grading.components.create', [$record, $period]))->assertOk();
    $this->actingAs($record->teacher)->post(route('grading.components.store', [$record, $period]), [
        'name' => 'Engagement', 'weight' => '10',
    ])->assertSessionHasNoErrors();
    $component = $period->gradingComponents()->firstOrFail();
    $this->actingAs($record->teacher)->get(route('grading.components.edit', [$record, $period, $component]))
        ->assertOk()->assertSee('Engagement')->assertSee('step="1"', false);
    $this->actingAs($record->teacher)->put(route('grading.components.update', [$record, $period, $component]), [
        'name' => 'Class engagement', 'weight' => '15',
    ])->assertSessionHasNoErrors();
    expect((float) $component->fresh()->weight)->toBe(15.0);
    $data = ['name' => 'Activity 1', 'maximum' => '3.500001', 'allow_negative' => '0', 'include_in_raw' => '0', 'include_in_maximum' => '1'];
    $this->actingAs($record->teacher)->post(route('scores.activities.store', [$record, $period, $component]), ['name' => 'Activity 1', 'maximum' => '3.500001'])->assertSessionHasNoErrors();
    $activity = $component->assessmentActivities()->firstOrFail();
    expect((float) $activity->maximum)->toBe(3.500001);
    $this->actingAs($record->teacher)->put(route('grading.activities.update', [$record, $period, $component, $activity]), $data)->assertSessionHasNoErrors();
    $this->actingAs($record->teacher)->get(route('grading.show', $record))
        ->assertSee('Class engagement')->assertSee('Activity 1')->assertSee('Excluded');
    $this->actingAs($record->teacher)->get(route('grading.activities.edit', [$record, $period, $component, $activity]))->assertOk()->assertSee('Activity 1');
    $this->actingAs($record->teacher)->put(route('grading.activities.update', [$record, $period, $component, $activity]), [
        ...$data, 'name' => 'Activity 2', 'allow_negative' => '1', 'include_in_raw' => '1', 'include_in_maximum' => '0',
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('assessment_activities', [
        'id' => $activity->id, 'name' => 'Activity 2', 'allow_negative' => 1, 'include_in_raw' => 1, 'include_in_maximum' => 0,
    ]);
    $this->actingAs($record->teacher)->get(route('grading.show', $record))->assertSee('Include at least one activity in the maximum total');
    $this->actingAs($record->teacher)->delete(route('grading.activities.destroy', [$record, $period, $component, $activity]))->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('assessment_activities', ['id' => $activity->id]);
    $remaining = AssessmentActivity::factory()->create(['grading_component_id' => $component->id]);
    $this->actingAs($record->teacher)->delete(route('grading.components.destroy', [$record, $period, $component]))->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('grading_components', ['id' => $component->id]);
    $this->assertDatabaseMissing('assessment_activities', ['id' => $remaining->id]);
});

test('component modal supplies the correct actions and safely preserves component values', function () {
    $component = GradingComponent::factory()->create(['name' => 'Teacher\'s "Quizzes" <1>', 'weight' => 25]);
    $period = $component->period;
    $record = $period->template->classRecord;

    $this->actingAs($record->teacher)->get(route('grading.show', $record))
        ->assertOk()
        ->assertSee('id="grading-component-form"', false)
        ->assertSee('data-action="'.route('grading.components.store', [$record, $period]).'"', false)
        ->assertSee('data-action="'.route('grading.components.update', [$record, $period, $component]).'"', false)
        ->assertSee('data-name="'.e($component->name).'"', false)
        ->assertSee('data-weight="25"', false);

    $this->actingAs(User::factory()->administrator()->create())->get(route('grading.show', $record))
        ->assertDontSee('data-component-modal', false)
        ->assertDontSee('id="grading-component-form"', false);
});

test('component modal requests receive validation errors without changing the component', function () {
    $component = GradingComponent::factory()->create(['name' => 'Original', 'weight' => 25]);
    $period = $component->period;
    $record = $period->template->classRecord;

    $this->actingAs($record->teacher)->postJson(route('grading.components.store', [$record, $period]), [
        'name' => '', 'weight' => 101,
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'weight']);
    $this->actingAs($record->teacher)->putJson(route('grading.components.update', [$record, $period, $component]), [
        'name' => 'Changed', 'weight' => 1.5,
    ])->assertUnprocessable()->assertJsonValidationErrors('weight');

    $this->assertDatabaseHas('grading_components', ['id' => $component->id, 'name' => 'Original', 'weight' => 25]);
    $this->assertDatabaseCount('grading_components', 1);
});

test('grading success messages are available to SweetAlert without marking errors as successful', function () {
    $component = GradingComponent::factory()->create();
    $record = $component->period->template->classRecord;

    $this->actingAs($record->teacher)
        ->withSession(['status' => 'Grading component updated.'])
        ->get(route('grading.show', $record))
        ->assertOk()
        ->assertSee('data-sweet-success role="status"', false)
        ->assertSee('Grading component updated.');

    $this->actingAs($record->teacher)
        ->withSession(['status' => null, 'error' => 'Unable to delete.'])
        ->get(route('grading.show', $record))
        ->assertOk()
        ->assertDontSee('data-sweet-success', false)
        ->assertSee('Unable to delete.');
});

test('delete confirmations identify components and activities and their score records', function () {
    $component = GradingComponent::factory()->create(['name' => 'Teacher\'s "Quizzes"']);
    $period = $component->period;
    $record = $period->template->classRecord;
    $activity = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'name' => 'Quiz <1>']);
    $emptyActivity = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'name' => 'Empty quiz']);
    $emptyComponent = GradingComponent::factory()->create(['grading_period_id' => $period->id, 'name' => 'Empty component']);
    StudentScore::factory()->create(['assessment_activity_id' => $activity->id, 'value' => 0]);
    StudentScore::factory()->create(['assessment_activity_id' => $activity->id, 'value' => null]);

    $periodName = $period->name === 'midterm' ? 'Midterm' : 'Final';
    $warning = 'This cannot be undone. Counts reflect when this page was loaded.';
    $componentMessage = "Permanently delete component \"{$component->name}\" ($periodName)?\n\n"
        ."2 activities will be deleted.\n2 score records and their history will be deleted.\n\n$warning";
    $activityMessage = "Permanently delete activity \"{$activity->name}\" in component \"{$component->name}\" ($periodName)?\n\n"
        ."2 score records and their history will be deleted.\n\n$warning";
    $emptyActivityMessage = "Permanently delete activity \"{$emptyActivity->name}\" in component \"{$component->name}\" ($periodName)?\n\n"
        ."No score records.\n\n$warning";
    $emptyComponentMessage = "Permanently delete component \"{$emptyComponent->name}\" ($periodName)?\n\n"
        ."No activities.\nNo score records.\n\n$warning";

    $response = $this->actingAs($record->teacher)->get(route('grading.show', $record))->assertOk();
    foreach ([$componentMessage, $activityMessage, $emptyActivityMessage, $emptyComponentMessage] as $message) {
        $response->assertSee('data-confirm="'.e($message).'"', false);
    }
});

test('moving an activity keeps scores and history and recalculates both components', function () {
    $component = GradingComponent::factory()->create(['name' => 'Quizzes']);
    $period = $component->period;
    $record = $period->template->classRecord;
    $destination = GradingComponent::factory()->create(['grading_period_id' => $period->id, 'name' => 'Projects']);
    $activity = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'name' => 'Moved quiz', 'maximum' => 10]);
    $remaining = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'maximum' => 10]);
    $existing = AssessmentActivity::factory()->create(['grading_component_id' => $destination->id, 'maximum' => 10]);
    $student = Student::factory()->create(['section_id' => $record->section_id]);
    $record->students()->attach($student);

    foreach ([[$activity, 5], [$remaining, 8], [$existing, 4]] as [$item, $score]) {
        $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $item]), ['score' => $score])->assertOk();
    }
    $savedScore = StudentScore::where('assessment_activity_id', $activity->id)->firstOrFail();
    $changeId = $savedScore->changes()->firstOrFail()->id;
    $params = [$record, $period, $component, $activity];

    $this->actingAs($record->teacher)->get(route('grading.activities.edit', $params))
        ->assertOk()->assertSee('Projects')->assertSee('Quizzes')->assertSee('keeps its scores and history');
    $this->actingAs($record->teacher)->get(route('grading.show', $record))
        ->assertSee('Edit / move')
        ->assertSee('id="grading-activity-form-'.$period->id.'"', false)
        ->assertSee('data-template="grading-activity-form-'.$period->id.'"', false)
        ->assertSee('data-action="'.route('grading.activities.update', $params).'"', false)
        ->assertSee('data-grading-component-id="'.$component->id.'"', false)
        ->assertSee('data-maximum="10.000000"', false)
        ->assertSee('>Projects</option>', false);
    $this->actingAs($record->teacher)->put(route('grading.activities.update', $params), [
        'name' => $activity->name, 'maximum' => 4, 'allow_negative' => 0,
        'include_in_raw' => 1, 'include_in_maximum' => 1, 'grading_component_id' => $destination->id,
    ])->assertSessionHasErrors('maximum');
    expect($activity->fresh()->grading_component_id)->toBe($component->id);
    $this->actingAs($record->teacher)->put(route('grading.activities.update', $params), [
        'name' => $activity->name, 'maximum' => 10, 'allow_negative' => 0,
        'include_in_raw' => 1, 'include_in_maximum' => 1, 'grading_component_id' => $destination->id,
    ])->assertRedirect(route('grading.show', $record))->assertSessionHasNoErrors();

    expect($activity->fresh()->grading_component_id)->toBe($destination->id);
    $this->assertDatabaseHas('student_scores', ['id' => $savedScore->id, 'assessment_activity_id' => $activity->id, 'value' => 5]);
    $this->assertDatabaseHas('score_changes', ['id' => $changeId, 'student_score_id' => $savedScore->id]);
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()->assertViewHas('gradesByStudent', fn ($grades) => $grades[$student->id]['periods']['midterm']['components'][$component->id]['raw'] == 8
            && $grades[$student->id]['periods']['midterm']['components'][$destination->id]['raw'] == 9);
    $this->actingAs($record->teacher)->get(route('scores.history', $record))
        ->assertOk()->assertSee('Moved quiz')->assertSee('Projects');
});

test('activity moves reject other periods or classes and unauthorized teachers', function () {
    $activity = AssessmentActivity::factory()->create(['name' => 'Original']);
    $component = $activity->component;
    $period = $component->period;
    $record = $period->template->classRecord;
    $otherPeriod = GradingPeriod::factory()->create(['grading_template_id' => $period->grading_template_id, 'name' => GradingPeriod::FINAL]);
    $otherPeriodComponent = GradingComponent::factory()->create(['grading_period_id' => $otherPeriod->id, 'name' => 'Other period']);
    $otherClassComponent = GradingComponent::factory()->create(['name' => 'Other class']);
    $params = [$record, $period, $component, $activity];
    $data = ['name' => 'Changed', 'maximum' => 20, 'allow_negative' => 0, 'include_in_raw' => 1, 'include_in_maximum' => 1];

    $this->actingAs($record->teacher)->get(route('grading.activities.edit', $params))
        ->assertOk()->assertDontSee('Other period')->assertDontSee('Other class');
    foreach ([$otherPeriodComponent->id, $otherClassComponent->id, 999999] as $destination) {
        $this->actingAs($record->teacher)->put(route('grading.activities.update', $params), [
            ...$data, 'grading_component_id' => $destination,
        ])->assertSessionHasErrors('grading_component_id');
    }
    $this->actingAs(User::factory()->teacher()->create())
        ->put(route('grading.activities.update', $params), [...$data, 'grading_component_id' => $component->id])->assertNotFound();
    $this->actingAs(User::factory()->administrator()->create())
        ->put(route('grading.activities.update', $params), [...$data, 'grading_component_id' => $component->id])->assertNotFound();
    $this->assertDatabaseHas('assessment_activities', [
        'id' => $activity->id, 'name' => 'Original', 'grading_component_id' => $component->id,
    ]);
});

test('configuration accepts only whole component weights and validates activity precision and flags', function () {
    $component = GradingComponent::factory()->create();
    $period = $component->period;
    $record = $period->template->classRecord;

    foreach (['-1', '101', '1.5', 'not-a-number'] as $weight) {
        $this->actingAs($record->teacher)->post(route('grading.components.store', [$record, $period]), ['name' => 'Tests', 'weight' => $weight])
            ->assertSessionHasErrors('weight');
    }
    foreach (['1.5', '10.123456'] as $weight) {
        $this->actingAs($record->teacher)->put(route('grading.components.update', [$record, $period, $component]), [
            'name' => $component->name,
            'weight' => $weight,
        ])->assertSessionHasErrors('weight');
    }
    foreach (['0', '-1', '1.1234567', '10000000000'] as $maximum) {
        $this->actingAs($record->teacher)->post(route('scores.activities.store', [$record, $period, $component]), [
            'maximum' => $maximum,
        ])->assertSessionHasErrors('maximum');
    }
    $activity = AssessmentActivity::factory()->create(['grading_component_id' => $component->id]);
    $this->actingAs($record->teacher)->put(route('grading.activities.update', [$record, $period, $component, $activity]), [
        'name' => 'Exam', 'maximum' => '10', 'allow_negative' => 'invalid',
    ])->assertSessionHasErrors(['allow_negative', 'include_in_raw', 'include_in_maximum']);
    $this->assertDatabaseCount('assessment_activities', 1);
});

test('configuration is visible to administrators but editable only by the owning teacher', function () {
    $activity = AssessmentActivity::factory()->create();
    $component = $activity->component;
    $period = $component->period;
    $record = $period->template->classRecord;
    $other = User::factory()->teacher()->create();
    $admin = User::factory()->administrator()->create();
    $params = [$record, $period, $component, $activity];

    $this->actingAs($admin)->get(route('grading.show', $record))->assertOk()->assertSee($activity->name)->assertDontSee('Add component');
    $this->actingAs($admin)->post(route('grading.store', $record))->assertNotFound();
    $this->actingAs($other)->get(route('grading.show', $record))->assertNotFound();
    $this->actingAs($other)->post(route('grading.components.store', [$record, $period]), ['name' => 'Bad', 'weight' => 20])->assertNotFound();
    $this->actingAs($other)->put(route('grading.activities.update', $params), [
        'name' => 'Bad', 'maximum' => 10, 'allow_negative' => 0, 'include_in_raw' => 1, 'include_in_maximum' => 1,
    ])->assertNotFound();
    $this->actingAs($other)->delete(route('grading.activities.destroy', $params))->assertNotFound();
    $this->assertDatabaseHas('assessment_activities', ['id' => $activity->id, 'name' => $activity->name]);
});

test('nested configuration ids cannot be forged across classes or periods', function () {
    $activity = AssessmentActivity::factory()->create();
    $component = $activity->component;
    $period = $component->period;
    $record = $period->template->classRecord;
    $other = AssessmentActivity::factory()->create();
    $foreignComponent = $other->component;
    $foreignPeriod = $foreignComponent->period;
    $this->actingAs($record->teacher)->get(route('grading.components.create', [$record, $foreignPeriod]))->assertNotFound();
    $this->actingAs($record->teacher)->post(route('scores.activities.store', [$record, $period, $foreignComponent]), ['maximum' => 10])->assertNotFound();
    $this->actingAs($record->teacher)->delete(route('grading.activities.destroy', [$record, $period, $component, $other]))->assertNotFound();
    $this->assertDatabaseHas('assessment_activities', ['id' => $other->id]);
});

test('guests cannot view or configure grading', function () {
    $record = ClassRecord::factory()->create();

    $this->get(route('grading.show', $record))->assertRedirect(route('login'));
    $this->post(route('grading.store', $record))->assertRedirect(route('login'));
});
