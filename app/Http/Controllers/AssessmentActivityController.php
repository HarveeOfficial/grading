<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAssessmentActivityRequest;
use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use App\ScoreValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssessmentActivityController extends Controller
{
    public function store(SaveAssessmentActivityRequest $request, ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent): RedirectResponse
    {
        DB::transaction(function () use ($classRecord, $gradingComponent, $request): void {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $activities = $gradingComponent->refresh()->assessmentActivities();
            $activities->create([
                'name' => $request->validated('name'),
                'maximum' => $request->validated('maximum'),
                'allow_negative' => false,
                'include_in_raw' => true,
                'include_in_maximum' => true,
            ]);
        });

        return back()->with('status', 'Assessment activity added for all enrolled students.')
            ->with('active_component', $gradingComponent->id);
    }

    public function edit(ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent, AssessmentActivity $assessmentActivity): View
    {
        return view('grading.activity-form', compact('classRecord', 'gradingPeriod', 'gradingComponent', 'assessmentActivity'));
    }

    public function update(SaveAssessmentActivityRequest $request, ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent, AssessmentActivity $assessmentActivity): RedirectResponse
    {
        DB::transaction(function () use ($classRecord, $assessmentActivity, $request): void {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $activity = $assessmentActivity->refresh();
            $data = $request->validated();
            $maximum = ScoreValue::scaled((string) $data['maximum']);
            if ($activity->scores()->whereNotNull('value')->get(['id', 'value'])
                ->contains(fn ($score) => ScoreValue::scaled($score->value) > $maximum)) {
                throw ValidationException::withMessages(['maximum' => 'The maximum cannot be lower than an existing score.']);
            }
            if (! (bool) $data['allow_negative'] && $activity->scores()->where('value', '<', 0)->exists()) {
                throw ValidationException::withMessages(['allow_negative' => 'Negative scores already exist for this activity.']);
            }
            $activity->update($data);
        });

        return redirect()->route('grading.show', $classRecord)->with('status', 'Assessment activity updated.');
    }

    public function destroy(ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent, AssessmentActivity $assessmentActivity): RedirectResponse
    {
        DB::transaction(function () use ($classRecord, $assessmentActivity): void {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $activity = $assessmentActivity->refresh();
            $scoreIds = DB::table('student_scores')->where('assessment_activity_id', $activity->id)->select('id');
            DB::table('score_changes')->whereIn('student_score_id', $scoreIds)->delete();
            DB::table('student_scores')->where('assessment_activity_id', $activity->id)->delete();
            $activity->delete();
        });

        return redirect()->route('grading.show', $classRecord)->with('status', 'Assessment activity and its scores deleted.');
    }
}
