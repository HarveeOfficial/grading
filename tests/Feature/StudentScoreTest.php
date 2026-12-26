<?php

use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use App\Models\GradingTemplate;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

function loadExportedSheet(string $contents): Worksheet
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $contents);

    try {
        return (new Xlsx)->load($path)->getActiveSheet();
    } finally {
        unlink($path);
    }
}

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

test('excel score sheet provides a separate save notification with score context', function () {
    extract(scoreFixture());
    $student->update(['first_name' => 'Pat', 'last_name' => 'Lee']);

    $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()
        ->assertSee('data-save-notification', false)
        ->assertSee('data-student="'.$student->last_name.', '.$student->first_name.'"', false)
        ->assertSee('data-activity="Quiz 1"', false)
        ->assertDontSee('class="score-status', false);
});

test('excel score sheet provides visibility controls for each activity', function () {
    extract(scoreFixture());
    $other = AssessmentActivity::factory()->create(['grading_component_id' => $midComponent->id, 'name' => 'Quiz 2']);

    $response = $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()
        ->assertSee('Show or hide activities');

    foreach ([$midActivity, $other, $finalActivity] as $activity) {
        $response->assertSee('data-activity-id="'.$activity->id.'"', false)
            ->assertSee('hiddenActivities['.$activity->id.']', false);
    }
});

test('excel score sheet exposes the next student page for activity navigation', function () {
    extract(scoreFixture());
    $students = Student::factory()->count(15)->create(['section_id' => $record->section_id]);
    $record->students()->attach($students);

    $response = $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()
        ->assertSee('Press Enter to move to the next student for the same activity.');

    $nextPageUrl = $response->viewData('students')->nextPageUrl();
    $response->assertSee('data-next-page="'.e($nextPageUrl).'"', false);

    $this->actingAs($record->teacher)->get($nextPageUrl)
        ->assertOk()
        ->assertSee('data-next-page=""', false);
});

test('legacy individual score URL redirects to the Excel score sheet', function () {
    extract(scoreFixture());

    $this->actingAs($record->teacher)->get(route('scores.index', $record))
        ->assertRedirect(route('scores.excel', $record));
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()
        ->assertDontSee('Individual score entry');
    $this->actingAs($record->teacher)->get(route('class-records.show', $record))
        ->assertOk()
        ->assertSee(route('scores.excel', $record))
        ->assertDontSee('Individual score entry');
    $this->actingAs(User::factory()->teacher()->create())->get(route('scores.index', $record))
        ->assertNotFound();
});

test('excel score sheet searches enrolled students by name and number', function () {
    extract(scoreFixture());
    $student->update(['first_name' => 'Pat', 'last_name' => 'Lee']);
    $other = Student::factory()->create([
        'section_id' => $record->section_id,
        'student_number' => 'OTHER-02',
        'last_name' => 'Rivers',
    ]);
    $record->students()->attach($other);

    foreach ([['STUDENT-01', $student], ['Rivers', $other]] as [$search, $expectedStudent]) {
        $this->actingAs($record->teacher)->get(route('scores.excel', [$record, 'search' => $search]))
            ->assertOk()
            ->assertViewHas('students', fn ($students) => $students->total() === 1
                && $students->first()->is($expectedStudent))
            ->assertSee($search);
    }

    $this->actingAs($record->teacher)->get(route('scores.excel', [$record, 'search' => 'missing']))
        ->assertOk()
        ->assertSee('No students match your search.')
        ->assertDontSee('STUDENT-01');
});

test('excel score sheet restores saved scores in the correct student and activity cells', function () {
    extract(scoreFixture());
    $other = Student::factory()->create(['section_id' => $record->section_id]);
    $record->students()->attach($other);
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])->assertOk();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $other, $midActivity]), ['score' => '0'])->assertOk();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $finalActivity]), ['score' => '8'])->assertOk();

    $html = $this->actingAs($record->teacher)->get(route('scores.excel', $record))->assertOk()->getContent();
    foreach ([
        [$student->id, $midActivity->id, '5.000000'],
        [$other->id, $midActivity->id, '0.000000'],
        [$student->id, $finalActivity->id, '8.000000'],
        [$other->id, $finalActivity->id, ''],
    ] as [$studentId, $activityId, $value]) {
        $key = $studentId.'-'.$activityId;
        $matched = preg_match('/<form\b[^>]*data-cell-key="'.preg_quote($key, '/').'"[^>]*>(.*?)<\/form>/s', $html, $form);
        expect($matched)->toBe(1)
            ->and($form[1])->toContain('data-saved="'.$value.'"')->toContain('value="'.$value.'"');
    }
});

test('score entry inputs use tenth-point steps without changing saved score precision', function () {
    extract(scoreFixture());
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5.123456'])
        ->assertOk();

    $html = $this->actingAs($record->teacher)->get(route('scores.excel', $record))->assertOk()->getContent();
    $matched = preg_match('/<input\b[^>]*name="score"[^>]*data-saved="5\.123456"[^>]*>/', $html, $input);
    expect($matched)->toBe(1)
        ->and($input[0])->toContain('step="0.1"')
        ->toContain('value="5.123456"');

    expect(StudentScore::firstOrFail()->value)->toBe('5.123456');
});

test('excel score sheet rounds displayed values without changing stored scores', function () {
    extract(scoreFixture());
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5.123456'])
        ->assertOk()
        ->assertJsonPath('grades.periods.midterm.grade', 57.685184);

    foreach ([$record->teacher, User::factory()->administrator()->create()] as $user) {
        $html = $this->actingAs($user)->get(route('scores.excel', $record))->assertOk()->getContent();
        $matched = preg_match('/<tr data-grade-student="'.$student->id.'">(.*?)<\/tr>/s', $html, $row);
        expect($matched)->toBe(1)
            ->and($row[1])->toContain('>5.1</')
            ->toContain('>15.4</td>')
            ->toContain('data-result="period-grade">57.7</span>');
        if ($user->isTeacher()) {
            expect($row[1])->toContain('data-saved="5.123456"')
                ->toContain('value="5.123456"');
        }
    }

    expect(StudentScore::firstOrFail()->value)->toBe('5.123456');
});

test('excel score sheet shows all period components and the calculated grade in each student row', function () {
    extract(scoreFixture());
    $component = GradingComponent::factory()->create(['grading_period_id' => $midterm->id, 'name' => 'Projects', 'weight' => 20]);
    $activity = AssessmentActivity::factory()->create(['grading_component_id' => $component->id, 'name' => 'Project 1', 'maximum' => 10]);

    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])->assertOk();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $activity]), ['score' => '4'])->assertOk();

    $html = $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()
        ->assertSee('Profile details')
        ->assertSee('Project 1')
        ->assertSee($record->section->label())
        ->getContent();

    $matched = preg_match('/<tr data-grade-student="'.$student->id.'">(.*?)<\/tr>/s', $html, $row);
    expect($matched)->toBe(1)
        ->and($row[1])->toContain(
            'data-cell-key="'.$student->id.'-'.$midActivity->id.'"',
            'data-cell-key="'.$student->id.'-'.$activity->id.'"',
            'data-component-id="'.$midComponent->id.'" data-result="weighted"',
            'data-component-id="'.$component->id.'" data-result="weighted"',
            'data-result="period-grade">61.5</span>',
        );
});

test('excel score sheet supports full, combined, and tab views while retaining the selected component', function () {
    extract(scoreFixture());
    $component = GradingComponent::factory()->create(['grading_period_id' => $midterm->id, 'name' => 'Projects']);
    $activity = AssessmentActivity::factory()->create(['grading_component_id' => $component->id]);

    $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()
        ->assertSee("viewMode: 'tabs'", false)
        ->assertSee('Full view')
        ->assertSee('Full View (Midterm and Final)')
        ->assertSee('Tab view');

    $this->actingAs($record->teacher)->get(route('scores.excel', [
        'classRecord' => $record, 'view' => 'full',
    ]))->assertOk()
        ->assertSee("viewMode: 'full'", false)
        ->assertSee("@click=\"activeComponents['midterm'] = ".$component->id."; viewMode = 'tabs'\"", false);

    $combined = $this->actingAs($record->teacher)->get(route('scores.excel', [
        'classRecord' => $record, 'view' => 'combined',
    ]))->assertOk()
        ->assertSee("viewMode: 'combined'", false)
        ->getContent();

    expect(substr_count($combined, '<tr data-grade-student="'.$student->id.'">'))->toBe(1);
    preg_match('/<tr data-grade-student="'.$student->id.'">(.*?)<\/tr>/s', $combined, $row);
    expect($row[1])->toContain(
        'data-cell-key="'.$student->id.'-'.$midActivity->id.'"',
        'data-grade-period="midterm"',
        'data-cell-key="'.$student->id.'-'.$finalActivity->id.'"',
        'data-grade-period="final"',
    )
        ->and(strpos($row[1], 'data-grade-period="midterm"'))->toBeLessThan(strpos($row[1], 'data-cell-key="'.$student->id.'-'.$finalActivity->id.'"'));

    $this->actingAs($record->teacher)->get(route('scores.excel', [
        'classRecord' => $record, 'view' => 'tabs', 'component' => $component->id,
    ]))->assertOk()
        ->assertSee("viewMode: 'tabs'", false)
        ->assertSee('\u0022midterm\u0022:'.$component->id, false)
        ->assertSee("componentVisible('midterm', ".$component->id.')', false)
        ->assertSee('data-cell-key="'.$student->id.'-'.$activity->id.'"', false);

    $this->actingAs($record->teacher)->get(route('scores.excel', ['classRecord' => $record, 'view' => 'invalid']))
        ->assertOk()
        ->assertSee("viewMode: 'tabs'", false);
});

test('excel score sheet keeps the selected component visible after adding an activity or validation failure', function () {
    extract(scoreFixture());
    $sheet = route('scores.excel', $record);
    $add = route('scores.activities.store', [$record, $final, $finalComponent]);

    $this->actingAs($record->teacher)->get($sheet)
        ->assertOk()
        ->assertSee('id="period-tab-midterm"', false)
        ->assertSee('id="period-tab-final"', false)
        ->assertSee('id="component-tab-'.$midComponent->id.'"', false)
        ->assertSee('id="component-tab-'.$finalComponent->id.'"', false);

    $this->actingAs($record->teacher)->from($sheet)->post($add, [
        'name' => 'New exam',
        'maximum' => '10',
        'activity_component' => $finalComponent->id,
    ])->assertRedirect($sheet)->assertSessionHas('active_component', $finalComponent->id);
    $this->actingAs($record->teacher)->get($sheet)->assertSee("activePeriod: 'final'", false)->assertSee('New exam');

    $this->actingAs($record->teacher)->from($sheet)->post($add, [
        'name' => 'Retry exam',
        'maximum' => '',
        'activity_component' => $finalComponent->id,
    ])->assertSessionHasErrors('maximum');
    $this->actingAs($record->teacher)->get($sheet)->assertSee("activePeriod: 'final'", false)->assertSee('value="Retry exam"', false);
});

test('activities are added from the score sheet for every enrolled student', function () {
    extract(scoreFixture());
    $otherStudent = Student::factory()->create(['last_name' => 'Zulu']);
    $record->students()->attach($otherStudent);
    $sheet = route('scores.excel', $record);
    $add = route('scores.activities.store', [$record, $midterm, $midComponent]);

    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])
        ->assertJsonPath('grades.periods.midterm.grade', 57.5);
    $this->actingAs($record->teacher)->get($sheet)->assertOk()->assertSee('+ Add activity');
    $this->actingAs($record->teacher)->get(route('grading.show', $record))->assertDontSee('Add activity');
    $this->actingAs($record->teacher)->from($sheet)->post($add, ['name' => 'Quiz 2', 'maximum' => '20.5'])
        ->assertRedirect($sheet)->assertSessionHasNoErrors();
    $activity = $midComponent->assessmentActivities()->where('name', 'Quiz 2')->firstOrFail();
    expect($activity->maximum)->toBe('20.500000')->and($activity->allow_negative)->toBeFalse()
        ->and($activity->include_in_raw)->toBeTrue()->and($activity->include_in_maximum)->toBeTrue();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])
        ->assertJsonPath('grades.periods.midterm.status', 'INC')
        ->assertJsonPath('grades.periods.midterm.grade', 50 + (5 / 30.5 * 30) / 2)
        ->assertJsonPath('grades.periods.midterm.missing', true);
    $this->assertDatabaseMissing('student_scores', ['assessment_activity_id' => $activity->id]);
    $this->actingAs($record->teacher)->get($sheet)->assertSee('Quiz 2')->assertSee('Missing score(s).');
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))->assertSee('Quiz 2');
    $this->actingAs($record->teacher)->post($add, ['name' => 'Activity', 'maximum' => '10'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('assessment_activities', ['grading_component_id' => $midComponent->id, 'name' => 'Activity']);
});

test('activity creation enforces authorization scope and positive precise maxima even without students', function () {
    extract(scoreFixture());
    $record->students()->detach($student);
    $add = route('scores.activities.store', [$record, $midterm, $midComponent]);
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))->assertOk()->assertSee('+ Add activity');
    foreach (['0', '-1', '1.1234567', '10000000000', 'invalid'] as $maximum) {
        $this->actingAs($record->teacher)->post($add, ['name' => 'Quiz', 'maximum' => $maximum])->assertSessionHasErrors('maximum');
    }
    $this->actingAs(User::factory()->teacher()->create())->post($add, ['name' => 'Quiz', 'maximum' => 10])->assertNotFound();
    $this->actingAs(User::factory()->administrator()->create())->post($add, ['name' => 'Quiz', 'maximum' => 10])->assertNotFound();
    $foreign = GradingComponent::factory()->create();
    $this->actingAs($record->teacher)->post(route('scores.activities.store', [$record, $midterm, $foreign]), ['name' => 'Quiz', 'maximum' => 10])->assertNotFound();
    $this->actingAs($record->teacher)->post($add, ['name' => 'Quiz', 'maximum' => '10'])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('assessment_activities', 3);
});

test('activity names are required and validated when adding from the score sheet', function () {
    extract(scoreFixture());
    $add = route('scores.activities.store', [$record, $midterm, $midComponent]);

    foreach ([null, '', str_repeat('a', 101)] as $name) {
        $this->actingAs($record->teacher)->post($add, ['name' => $name, 'maximum' => '10'])
            ->assertSessionHasErrors('name');
    }
    $this->actingAs($record->teacher)->post($add, ['name' => 'Quiz 1', 'maximum' => '10'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('assessment_activities', ['grading_component_id' => $midComponent->id, 'name' => 'Quiz 1']);
});

test('excel score sheet displays enrolled and archived students together', function () {
    extract(scoreFixture());
    $student->update(['last_name' => 'Alpha']);
    $second = Student::factory()->create(['last_name' => 'Zulu']);
    $record->students()->attach($second);
    $second->delete();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '3'])->assertOk();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $second, $midActivity]), ['score' => '7'])->assertOk();
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()
        ->assertSee('Alpha, '.$student->first_name)
        ->assertSee('Zulu, '.$second->first_name.' (Archived)')
        ->assertSee('value="3.000000"', false)
        ->assertSee('value="7.000000"', false);
});

test('scores are saved by activity and grades are calculated from both periods', function () {
    extract(scoreFixture());
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()->assertSee('STUDENT-01')->assertSee('Quiz 1')->assertSee('Final exam')->assertSee('Missing score(s).');
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])
        ->assertOk()->assertJsonPath('grades.periods.midterm.grade', 57.5)
        ->assertJsonPath('grades.periods.final.grade', 50)
        ->assertJsonPath('grades.periods.final.status', 'INC')
        ->assertJsonPath('grades.periods.final.missing', true)
        ->assertJsonPath('grades.overall.grade', 53.75)
        ->assertJsonPath('grades.overall.remark', 'Failed')
        ->assertJsonPath('grades.overall.missing', true);
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $finalActivity]), ['score' => '8'])
        ->assertOk()->assertJsonPath('grades.periods.final.grade', 62)
        ->assertJsonPath('grades.overall.grade', 59.75)->assertJsonPath('grades.overall.remark', 'Failed');
    $this->assertDatabaseCount('student_scores', 2);
    $this->assertDatabaseCount('score_changes', 2);
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))
        ->assertOk()->assertSee('data-result="period-grade">57.5</span>', false)->assertSee('data-result="period-grade">62.0</span>', false);
    $this->actingAs($record->teacher)->get(route('scores.summary', $record))->assertSee('59.75')->assertSee('Failed');
});

test('the class grading base applies to both period grades and their overall average', function () {
    extract(scoreFixture());
    $this->actingAs($record->teacher)->put(route('grading.update', $record), ['base_grade' => '60'])
        ->assertSessionHasNoErrors();

    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])
        ->assertJsonPath('grades.periods.midterm.grade', 67.5);
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $finalActivity]), ['score' => '8'])
        ->assertJsonPath('grades.periods.midterm.grade', 67.5)
        ->assertJsonPath('grades.periods.final.grade', 72)
        ->assertJsonPath('grades.overall.grade', 69.75);
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))->assertSee('67.5')->assertSee('72');
    $this->actingAs($record->teacher)->get(route('scores.summary', $record))->assertOk()->assertSee('67.5')->assertSee('72')->assertSee('69.75');
    $this->actingAs($record->teacher)->get(route('scores.excel', $record))->assertOk()->assertDontSee('data-student-summary', false);
});

test('the grade summary xlsx export is no longer available', function () {
    extract(scoreFixture());

    $this->actingAs($record->teacher)
        ->get('/class-records/'.$record->id.'/scores/summary/export')
        ->assertStatus(405);
});

test('the grade summary offers pdf export and downloads a real pdf', function () {
    extract(scoreFixture());

    $this->actingAs($record->teacher)->get(route('scores.summary', $record))
        ->assertOk()
        ->assertDontSee('Export summary (XLSX)')
        ->assertSee(route('scores.export', $record))
        ->assertSee('Export summary (PDF)')
        ->assertSee(route('scores.summary.pdf', $record));

    $response = $this->actingAs($record->teacher)->get(route('scores.summary.pdf', $record))
        ->assertOk()
        ->assertDownload();

    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($response->getContent(), 0, 5))->toBe('%PDF-');
});

test('individual class record export names the subject section and academic period', function () {
    $record = ClassRecord::factory()->create();
    $record->subject->update(['code' => 'IT-221']);
    $record->section->course->update(['code' => 'BSIT']);
    $record->section->yearLevel->update(['name' => '2nd Year']);
    $record->section->update(['name' => 'A']);
    $record->academicYear->update(['name' => '2026-2027']);
    $record->semester->update(['name' => '2nd Semester']);

    $response = $this->actingAs($record->teacher)->get(route('scores.export', $record))
        ->assertOk()->assertDownload('class-record-it-221-bsit-2nd-year-a-2026-2027-2nd-semester.xlsx');
    expect(loadExportedSheet($response->streamedContent())->getTitle())->toBe('Class Record');

    $record->subject->update(['code' => str_repeat('s', 40)]);
    $record->section->course->update(['code' => str_repeat('c', 40)]);
    $record->section->yearLevel->update(['name' => str_repeat('y', 40)]);
    $record->section->update(['name' => str_repeat('a', 40)]);
    $record->academicYear->update(['name' => str_repeat('p', 40)]);
    $record->semester->update(['name' => str_repeat('m', 40)]);
    $this->actingAs($record->teacher)->get(route('scores.export', $record))
        ->assertOk()->assertDownload('class-record-'.implode('-', array_map(fn ($letter) => str_repeat($letter, 24), ['s', 'c', 'y', 'a', 'p', 'm'])).'.xlsx');
});

test('selected class records export to separate worksheets with their own students and formulas', function () {
    extract(scoreFixture());
    $record->subject->update(['code' => 'A/VERY-LONG-SUBJECT-CODE-FOR-EXPORT']);
    $other = ClassRecord::factory()->create([
        'teacher_id' => $record->teacher_id,
        'subject_id' => $record->subject_id,
        'section_id' => $record->section_id,
    ]);
    $otherStudent = Student::factory()->create(['section_id' => $other->section_id, 'student_number' => 'OTHER-02']);
    $other->students()->attach($otherStudent);
    $otherTemplate = GradingTemplate::factory()->create(['class_record_id' => $other->id]);
    $otherPeriod = GradingPeriod::factory()->create(['grading_template_id' => $otherTemplate->id, 'name' => 'midterm']);
    $otherComponent = GradingComponent::factory()->create(['grading_period_id' => $otherPeriod->id, 'weight' => 30]);
    $otherActivity = AssessmentActivity::factory()->create(['grading_component_id' => $otherComponent->id, 'maximum' => 10]);
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])->assertOk();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$other, $otherStudent, $otherActivity]), ['score' => '8'])->assertOk();

    $this->actingAs($record->teacher)->get(route('scores.summary', $record))
        ->assertOk()
        ->assertSee(route('scores.export', $record))
        ->assertDontSee('export-class-records');

    $this->actingAs($record->teacher)->get(route('class-records.index'))
        ->assertOk()
        ->assertSee(route('scores.export.selected'))
        ->assertSee('Export class records (XLSX)')
        ->assertViewHas('exportRecords', fn ($records) => $records->contains($record) && $records->contains($other));

    $response = $this->actingAs($record->teacher)->post(route('scores.export.selected'), [
        'class_record_ids' => [$record->id, $other->id],
    ])->assertOk()->assertDownload('class-records.xlsx');
    $first = loadExportedSheet($response->streamedContent());
    $workbook = $first->getParent();
    $second = $workbook->getSheet(1);

    expect($workbook->getSheetCount())->toBe(2)
        ->and($first->getTitle())->not->toBe($second->getTitle())
        ->and(mb_strlen($first->getTitle()))->toBeLessThanOrEqual(31)
        ->and($first->getTitle())->not->toContain('/')
        ->and($first->getCell('A12')->getValue())->toBe($student->student_number)
        ->and($first->getCell('D12')->getValue())->toEqual(5)
        ->and($first->getCell('E12')->getValue())->toBe('=SUM(D12)')
        ->and($first->getCell('E12')->getCalculatedValue())->toEqual(5)
        ->and($second->getCell('A12')->getValue())->toBe($otherStudent->student_number)
        ->and($second->getCell('D12')->getValue())->toEqual(8)
        ->and($second->getCell('E12')->getCalculatedValue())->toEqual(8);

    $single = $this->actingAs($record->teacher)->post(route('scores.export.selected'), [
        'class_record_ids' => [$other->id],
    ])->assertOk();
    $onlySheet = loadExportedSheet($single->streamedContent());
    expect($onlySheet->getParent()->getSheetCount())->toBe(1)
        ->and($onlySheet->getCell('A12')->getValue())->toBe($otherStudent->student_number);
});

test('multi-record export uses short worksheet names and distinguishes duplicates', function () {
    $record = ClassRecord::factory()->create();
    $record->subject->update(['code' => 'IT-221']);
    $record->section->update(['name' => 'A']);
    $otherSection = Section::factory()->create(['name' => 'B']);
    $other = ClassRecord::factory()->create([
        'teacher_id' => $record->teacher_id,
        'subject_id' => $record->subject_id,
        'section_id' => $otherSection->id,
    ]);
    $duplicate = ClassRecord::factory()->create([
        'teacher_id' => $record->teacher_id,
        'subject_id' => $record->subject_id,
        'section_id' => $record->section_id,
    ]);

    $response = $this->actingAs($record->teacher)->post(route('scores.export.selected'), [
        'class_record_ids' => [$record->id, $other->id, $duplicate->id],
    ])->assertOk();
    $workbook = loadExportedSheet($response->streamedContent())->getParent();

    expect($workbook->getSheetNames())->toBe(['IT-221 - A', 'IT-221 - B', 'IT-221 - A 1']);
});

test('multi-record export checks access to every selected class', function () {
    extract(scoreFixture());
    $other = ClassRecord::factory()->create();

    $this->actingAs($record->teacher)->get(route('class-records.index'))
        ->assertViewHas('exportRecords', fn ($records) => ! $records->contains($other));
    $this->actingAs($record->teacher)->post(route('scores.export.selected'), [
        'class_record_ids' => [$record->id, $other->id],
    ])->assertNotFound();

    $admin = User::factory()->administrator()->create();
    $response = $this->actingAs($admin)->post(route('scores.export.selected'), [
        'class_record_ids' => [$record->id, $other->id],
    ])->assertOk();
    expect(loadExportedSheet($response->streamedContent())->getParent()->getSheetCount())->toBe(2);
    $this->actingAs(User::factory()->create())->post(route('scores.export.selected'), [
        'class_record_ids' => [$record->id],
    ])->assertForbidden();
});

test('department administrators can only export visible department records', function () {
    $admin = User::factory()->departmentAdmin()->create();
    $teacher = User::factory()->teacher()->create(['department_id' => $admin->department_id]);
    $record = ClassRecord::factory()->create(['teacher_id' => $teacher->id]);
    $other = ClassRecord::factory()->create();

    $this->actingAs($admin)->get(route('class-records.index'))
        ->assertViewHas('exportRecords', fn ($records) => $records->contains($record) && ! $records->contains($other));
    $this->actingAs($admin)->post(route('scores.export.selected'), [
        'class_record_ids' => [$record->id, $other->id],
    ])->assertNotFound();
});

test('multi-record export rejects empty duplicate and nonexistent selections', function () {
    extract(scoreFixture());
    $url = route('scores.export.selected');

    $this->actingAs($record->teacher)->from(route('class-records.index'))->followingRedirects()->post($url, [])
        ->assertOk()->assertSee('show: true', false);
    $this->actingAs($record->teacher)->post($url, [
        'class_record_ids' => [$record->id, $record->id],
    ])->assertSessionHasErrors('class_record_ids.0');
    $this->actingAs($record->teacher)->post($url, [
        'class_record_ids' => [$record->id, 999999999],
    ])->assertNotFound();
});

test('the pdf grade report shows only the requested grades for each student', function () {
    extract(scoreFixture());
    $record->load(['subject', 'section.course', 'section.yearLevel', 'academicYear', 'semester', 'teacher']);
    $grades = [
        'periods' => [
            'midterm' => ['grade' => 80.5, 'status' => 'Complete', 'missing' => false],
            'final' => ['grade' => null, 'status' => 'Not configured', 'missing' => true],
        ],
        'overall' => ['grade' => null, 'remark' => 'Not configured', 'missing' => true],
    ];

    $this->view('scores.summary-pdf', [
        'classRecord' => $record,
        'students' => collect([$student]),
        'gradesByStudent' => [$student->id => $grades],
    ])->assertSeeInOrder(['ID No.', 'Name', 'Course', 'Midterm', 'Final', 'Final Grade'])
        ->assertSee($student->student_number)
        ->assertSee($student->last_name)
        ->assertSee('80.5')
        ->assertSee('Not configured')
        ->assertDontSee('Missing score(s).')
        ->assertDontSee('Remarks')
        ->assertDontSee('Prelim');
});

test('the full class record groups activities and component totals by grading period', function () {
    extract(scoreFixture());
    $student->update(['last_name' => 'Alpha']);
    $secondActivity = AssessmentActivity::factory()->create(['grading_component_id' => $midComponent->id, 'name' => 'Quiz 2', 'maximum' => 20]);
    $emptyComponent = GradingComponent::factory()->create(['grading_period_id' => $midterm->id, 'name' => 'Projects', 'weight' => 20]);
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5']);
    $record->students()->attach(Student::factory()->create(['section_id' => $record->section_id, 'last_name' => 'Zzz']));

    $response = $this->actingAs($record->teacher)->get(route('scores.export', $record))->assertOk();
    expect($response->headers->get('content-type'))->toContain('spreadsheetml');

    $sheet = loadExportedSheet($response->streamedContent());
    expect($sheet->getCell('A9')->getValue())->toBe('Profile details')
        ->and($sheet->getCell('D9')->getValue())->toBe('Midterm')
        ->and($sheet->getCell('M9')->getValue())->toBe('Final')
        ->and($sheet->getCell('D10')->getValue())->toBe('Quizzes')
        ->and($sheet->getCell('I10')->getValue())->toBe($emptyComponent->name)
        ->and($sheet->getCell('M10')->getValue())->toBe('Exam')
        ->and($sheet->getCell('L10')->getValue())->toBe('Period result')
        ->and($sheet->getCell('R9')->getValue())->toBe('Overall results')
        ->and($sheet->getCell('D11')->getValue())->toBe("Quiz 1\n(/10)")
        ->and($sheet->getCell('E11')->getValue())->toBe($secondActivity->name."\n(/20)")
        ->and($sheet->getCell('F11')->getValue())->toBe('Raw')
        ->and($sheet->getCell('H11')->getValue())->toBe("Weighted\n(30%)")
        ->and($sheet->getCell('L11')->getValue())->toBe('Midterm Grade')
        ->and($sheet->getCell('R11')->getValue())->toBe('Overall')
        ->and($sheet->getCell('A12')->getValue())->toBe($student->student_number)
        ->and($sheet->getCell('D12')->getValue())->toEqual(5)
        ->and($sheet->getCell('E12')->getValue())->toBeNull()
        ->and($sheet->getCell('F12')->getValue())->toBe('=SUM(D12,E12)')
        ->and($sheet->getCell('F12')->getCalculatedValue())->toEqual(5)
        ->and($sheet->getCell('G12')->getValue())->toBe('=SUM(10,20)')
        ->and($sheet->getCell('G12')->getCalculatedValue())->toEqual(30)
        ->and($sheet->getCell('H12')->getValue())->toBe('=F12/G12*30')
        ->and($sheet->getCell('H12')->getCalculatedValue())->toEqual(5)
        ->and($sheet->getCell('L12')->getValue())->toBe('=IF(COUNT(H12,K12)=2,(H12+K12)/2+50,"Not configured")')
        ->and($sheet->getCell('L12')->getCalculatedValue())->toBe('Not configured')
        ->and($sheet->getCell('R12')->getCalculatedValue())->toBe('')
        ->and($sheet->getCell('S12')->getCalculatedValue())->toBe('Not configured')
        ->and($sheet->getCell('L12')->getAppliedStyle()->getFill()->getStartColor()->getRGB())->toBe('FEE2E2')
        ->and($sheet->getCell('L13')->getAppliedStyle()->getFill()->getStartColor()->getRGB())->toBe('FEE2E2')
        ->and($sheet->getCell('E12')->getStyle()->getFill()->getStartColor()->getRGB())->toBe('FEF9C3')
        ->and($sheet->getCell('F12')->getStyle()->getFill()->getStartColor()->getRGB())->toBe('FEF3C7')
        ->and($sheet->getCell('I10')->getStyle()->getFill()->getStartColor()->getRGB())->toBe('DCFCE7')
        ->and($sheet->getMergeCells())->toContain('D9:L9', 'D10:H10', 'I10:K10', 'M9:Q9')
        ->and($sheet->getFreezePane())->toBe('D12')
        ->and($sheet->getAutoFilter()->getRange())->toBe('A11:S11')
        ->and($sheet->getColumnDimension('D')->getWidth())->toBeLessThan(20);

    $sheet->setCellValue('K12', 10);
    Calculation::getInstance($sheet->getParent())->clearCalculationCache();
    expect($sheet->getCell('L12')->getCalculatedValue())->toEqual(57.5)
        ->and($sheet->getCell('R12')->getCalculatedValue())->toEqual(53.75)
        ->and($sheet->getCell('S12')->getCalculatedValue())->toBe('Failed')
        ->and($sheet->getCell('L12')->getAppliedStyle()->getFill()->getStartColor()->getRGB())->not->toBe('FEE2E2')
        ->and($sheet->getCell('L13')->getAppliedStyle()->getFill()->getStartColor()->getRGB())->toBe('FEE2E2');
});

test('the full class record exports live formulas for period and overall grades', function () {
    extract(scoreFixture());
    $secondMidtermComponent = GradingComponent::factory()->create([
        'grading_period_id' => $midterm->id,
        'name' => 'Projects',
        'weight' => 20,
    ]);
    $secondMidtermActivity = AssessmentActivity::factory()->create([
        'grading_component_id' => $secondMidtermComponent->id,
        'name' => 'Project 1',
        'maximum' => 10,
    ]);

    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '8'])->assertOk();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $secondMidtermActivity]), ['score' => '7'])->assertOk();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $finalActivity]), ['score' => '9'])->assertOk();

    $response = $this->actingAs($record->teacher)->get(route('scores.export', $record))->assertOk();
    $sheet = loadExportedSheet($response->streamedContent());

    expect($sheet->getCell('L12')->getValue())->toBe('=(G12+K12)/2+50')
        ->and($sheet->getCell('L12')->getCalculatedValue())->toEqual(69)
        ->and($sheet->getCell('Q12')->getValue())->toBe('=(P12)/2+50')
        ->and($sheet->getCell('Q12')->getCalculatedValue())->toEqual(63.5)
        ->and($sheet->getCell('R12')->getValue())->toBe('=(L12+Q12)/2')
        ->and($sheet->getCell('R12')->getCalculatedValue())->toEqual(66.25)
        ->and($sheet->getCell('S12')->getCalculatedValue())->toBe('Failed');
});

test('exported remarks recalculate after scores are edited', function () {
    extract(scoreFixture());
    $finalComponent->update(['weight' => 100]);

    $response = $this->actingAs($record->teacher)->get(route('scores.export', $record))->assertOk();
    $sheet = loadExportedSheet($response->streamedContent());

    expect($sheet->getCell('O12')->getCalculatedValue())->toBe('Failed');
    $sheet->setCellValue('D12', 10);
    $sheet->setCellValue('I12', 10);
    Calculation::getInstance($sheet->getParent())->clearCalculationCache();
    expect($sheet->getCell('H12')->getCalculatedValue())->toEqual(65)
        ->and($sheet->getCell('N12')->getCalculatedValue())->toEqual(82.5)
        ->and($sheet->getCell('O12')->getCalculatedValue())->toBe('Passed');

    $sheet->setCellValue('I12', 6.8);
    Calculation::getInstance($sheet->getParent())->clearCalculationCache();
    expect($sheet->getCell('N12')->getCalculatedValue())->toEqual(74.5)
        ->and($sheet->getCell('O12')->getCalculatedValue())->toBe('Passed');
});

test('exported overall results remain unconfigured if a period is missing', function () {
    extract(scoreFixture());
    $final->delete();

    $response = $this->actingAs($record->teacher)->get(route('scores.export', $record))->assertOk();
    $sheet = loadExportedSheet($response->streamedContent());

    expect($sheet->getCell('I12')->getValue())->toBe('=""')
        ->and($sheet->getCell('I12')->getCalculatedValue())->toBe('')
        ->and($sheet->getCell('J12')->getCalculatedValue())->toBe('Not configured');
});

test('the full class record exports when no grading periods or students exist', function () {
    $record = ClassRecord::factory()->create();

    $response = $this->actingAs($record->teacher)->get(route('scores.export', $record))->assertOk();
    $sheet = loadExportedSheet($response->streamedContent());

    expect($sheet->getCell('A9')->getValue())->toBe('Profile details')
        ->and($sheet->getCell('D11')->getValue())->toBe('Overall')
        ->and($sheet->getCell('E11')->getValue())->toBe('Remarks')
        ->and($sheet->getAutoFilter()->getRange())->toBe('A11:E11');
});

test('the full class record distinguishes a zero score from a missing score', function () {
    extract(scoreFixture());
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '0'])->assertOk();

    $response = $this->actingAs($record->teacher)->get(route('scores.export', $record))->assertOk();
    $sheet = loadExportedSheet($response->streamedContent());

    expect($sheet->getCell('D12')->getValue())->toEqual(0)
        ->and($sheet->getCell('D12')->getStyle()->getFill()->getStartColor()->getRGB())->not->toBe('FEF9C3')
        ->and($sheet->getCell('I12')->getValue())->toBeNull()
        ->and($sheet->getCell('I12')->getStyle()->getFill()->getStartColor()->getRGB())->toBe('FEF9C3');
});

test('the score sheet and grade summary paginate students', function () {
    extract(scoreFixture());
    $others = Student::factory()->count(15)->create(['section_id' => $record->section_id]);
    $record->students()->attach($others);

    foreach (['scores.excel', 'scores.summary'] as $name) {
        $this->actingAs($record->teacher)->get(route($name, $record))->assertOk()->assertSee('page=2', false);
        $this->actingAs($record->teacher)->get(route($name, [$record, 'page' => 2]))->assertOk()->assertDontSee('page=3', false);
    }
    expect(substr_count($this->actingAs($record->teacher)->get(route('scores.summary', $record))->getContent(), 'class="border-b hover:bg-blue-50"'))->toBe(15);
});

test('excel pagination restores the selected period and component', function () {
    extract(scoreFixture());
    $otherComponent = GradingComponent::factory()->create(['grading_period_id' => $midterm->id, 'name' => 'Projects']);
    $record->students()->attach(Student::factory()->count(15)->create(['section_id' => $record->section_id]));

    foreach ([['midterm', $otherComponent], ['final', $finalComponent]] as [$period, $component]) {
        $this->actingAs($record->teacher)->get(route('scores.excel', [
            'classRecord' => $record, 'page' => 2, 'period' => $period, 'component' => $component->id,
        ]))->assertOk()
            ->assertSee("activePeriod: '".$period."'", false)
            ->assertSee('\u0022'.$period.'\u0022:'.$component->id, false)
            ->assertSee('page=1', false);
    }

    $this->actingAs($record->teacher)->get(route('scores.excel', [
        'classRecord' => $record, 'page' => 2, 'period' => 'final', 'component' => 'invalid',
    ]))->assertOk()
        ->assertSee("activePeriod: 'final'", false)
        ->assertSee('\u0022final\u0022:'.$finalComponent->id, false);
});

test('zero blank and edits are distinct and each real change is audited', function () {
    extract(scoreFixture());
    $url = route('scores.store', [$record, $student, $midActivity]);
    $teacher = $record->teacher;
    $this->actingAs($teacher)->postJson($url, ['score' => null])->assertOk()
        ->assertJsonPath('grades.periods.midterm.grade', 50)
        ->assertJsonPath('grades.periods.midterm.missing', true)
        ->assertJsonPath('grades.overall.grade', 50)
        ->assertJsonPath('grades.overall.missing', true);
    $this->assertDatabaseCount('student_scores', 0);
    $this->actingAs($teacher)->postJson($url, ['score' => '0'])->assertOk()
        ->assertJsonPath('grades.periods.midterm.grade', 50)
        ->assertJsonPath('grades.periods.midterm.missing', false);
    $this->actingAs($teacher)->postJson($url, ['score' => '0.000000'])->assertOk();
    $this->actingAs($teacher)->postJson($url, ['score' => '5.125001'])->assertOk();
    $this->actingAs($teacher)->postJson($url, ['score' => null])->assertOk()
        ->assertJsonPath('grades.periods.midterm.status', 'INC')
        ->assertJsonPath('grades.periods.midterm.grade', 50)
        ->assertJsonPath('grades.periods.midterm.missing', true);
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
    $this->actingAs($teacher)->get(route('scores.excel', $record))
        ->assertOk()->assertSee('Missing score(s).');
    $this->actingAs($teacher)->get(route('scores.excel', $record))
        ->assertOk()->assertSee('Missing score(s).');
    $this->actingAs($teacher)->get(route('scores.summary', $record))
        ->assertOk()->assertSee('50')->assertSee('Missing score(s).');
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
    $this->actingAs($other)->get(route('scores.excel', $record))->assertNotFound();
    $this->actingAs($other)->get(route('scores.history', $record))->assertNotFound();
    $this->actingAs($other)->postJson($url, ['score' => '5'])->assertNotFound();
    $this->actingAs($admin)->get(route('scores.excel', $record))->assertOk()->assertSee('STUDENT-01')->assertDontSee('name="score"', false);
    $this->actingAs($admin)->postJson($url, ['score' => '5'])->assertNotFound();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $outsider, $midActivity]), ['score' => '5'])->assertNotFound();
    $this->actingAs($record->teacher)->postJson(route('scores.store', [$record, $student, $foreignActivity]), ['score' => '5'])->assertNotFound();
    $this->assertDatabaseCount('student_scores', 0);
    $this->assertDatabaseCount('score_changes', 0);
});

test('deleting an activity, component or enrolled student erases their scores and history', function () {
    extract(scoreFixture());
    $teacher = $record->teacher;
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '8'])->assertOk();
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $finalActivity]), ['score' => '8'])->assertOk();
    $this->actingAs($teacher)->delete(route('grading.activities.destroy', [$record, $midterm, $midComponent, $midActivity]))->assertSessionHas('status');
    $this->assertDatabaseMissing('assessment_activities', ['id' => $midActivity->id]);
    $this->assertDatabaseCount('student_scores', 1);
    $this->assertDatabaseCount('score_changes', 1);

    $this->actingAs($teacher)->delete(route('grading.components.destroy', [$record, $final, $finalComponent]))->assertSessionHas('status');
    $this->assertDatabaseCount('student_scores', 0);
    $this->assertDatabaseCount('score_changes', 0);

    $newActivity = AssessmentActivity::factory()->create(['grading_component_id' => $midComponent->id, 'maximum' => 10]);
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $newActivity]), ['score' => '4'])->assertOk();
    $this->actingAs($teacher)->delete(route('class-records.students.destroy', [$record, $student]))->assertSessionHas('status');
    $this->assertDatabaseCount('student_scores', 0);
    $this->assertDatabaseCount('score_changes', 0);
    $this->assertDatabaseMissing('class_record_students', ['class_record_id' => $record->id, 'student_id' => $student->id]);
});

test('score history prevents incompatible configuration edits', function () {
    extract(scoreFixture());
    $teacher = $record->teacher;
    $this->actingAs($teacher)->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '8'])->assertOk();
    $activityUrl = route('grading.activities.update', [$record, $midterm, $midComponent, $midActivity]);
    $data = ['name' => 'Quiz 1', 'maximum' => '7', 'allow_negative' => '0', 'include_in_raw' => '1', 'include_in_maximum' => '1'];
    $this->actingAs($teacher)->put($activityUrl, $data)->assertSessionHasErrors('maximum');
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
    $this->actingAs($teacher)->get(route('scores.excel', $record))->assertSee('60');
    $this->actingAs($teacher)->delete(route('grading.activities.destroy', [$record, $final, $finalComponent, $finalActivity]))->assertSessionHasNoErrors();
    $this->actingAs($teacher)->get(route('scores.excel', $record))->assertSee('Not configured');
});

test('configured component results remain available when another component is unconfigured', function () {
    extract(scoreFixture());
    GradingComponent::factory()->create(['grading_period_id' => $midterm->id, 'name' => 'Unconfigured']);

    $this->actingAs($record->teacher)
        ->postJson(route('scores.store', [$record, $student, $midActivity]), ['score' => '5'])
        ->assertOk()
        ->assertJsonPath('grades.periods.midterm.status', 'Not configured')
        ->assertJsonPath("grades.periods.midterm.components.{$midComponent->id}.raw", 5)
        ->assertJsonPath("grades.periods.midterm.components.{$midComponent->id}.maximum", 10)
        ->assertJsonPath("grades.periods.midterm.components.{$midComponent->id}.weighted", 15);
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
