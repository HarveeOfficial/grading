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
    public function create(ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent): View
    {
        return view('grading.activity-form', [
            'classRecord' => $classRecord,
            'gradingPeriod' => $gradingPeriod,
            'gradingComponent' => $gradingComponent,
            'assessmentActivity' => new AssessmentActivity,
        ]);
    }

    public function store(SaveAssessmentActivityRequest $request, ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent): RedirectResponse
    {
        DB::transaction(function () use ($classRecord, $gradingComponent, $request): void {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $gradingComponent->refresh()->assessmentActivities()->create($request->validated());
        });

        return redirect()->route('grading.show', $classRecord)->with('status', 'Assessment activity added.');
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
        $deleted = DB::transaction(function () use ($classRecord, $assessmentActivity): bool {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $activity = $assessmentActivity->refresh();
            if ($activity->scores()->exists()) {
                return false;
            }
            $activity->delete();

            return true;
        });

        return redirect()->route('grading.show', $classRecord)->with(
            $deleted ? 'status' : 'error',
            $deleted ? 'Assessment activity deleted.' : 'This activity has score history and cannot be deleted.',
        );
    }
}
