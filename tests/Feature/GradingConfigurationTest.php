<?php

use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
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
