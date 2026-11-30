<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveGradingComponentRequest;
use App\Models\ClassRecord;
use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GradingComponentController extends Controller
{
    public function create(ClassRecord $classRecord, GradingPeriod $gradingPeriod): View
    {
        return view('grading.component-form', [
            'classRecord' => $classRecord,
            'gradingPeriod' => $gradingPeriod,
            'gradingComponent' => new GradingComponent,
        ]);
    }

    public function store(SaveGradingComponentRequest $request, ClassRecord $classRecord, GradingPeriod $gradingPeriod): RedirectResponse
    {
        DB::transaction(function () use ($classRecord, $gradingPeriod, $request): void {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $gradingPeriod->refresh()->gradingComponents()->create($request->validated());
        });

        return redirect()->route('grading.show', $classRecord)->with('status', 'Grading component added.');
    }

    public function edit(ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent): View
    {
        return view('grading.component-form', compact('classRecord', 'gradingPeriod', 'gradingComponent'));
    }

    public function update(SaveGradingComponentRequest $request, ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent): RedirectResponse
    {
        DB::transaction(function () use ($classRecord, $gradingComponent, $request): void {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $gradingComponent->refresh()->update($request->validated());
        });

        return redirect()->route('grading.show', $classRecord)->with('status', 'Grading component updated.');
    }

    public function destroy(ClassRecord $classRecord, GradingPeriod $gradingPeriod, GradingComponent $gradingComponent): RedirectResponse
    {
        DB::transaction(function () use ($classRecord, $gradingComponent): void {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $component = $gradingComponent->refresh();
            $activityIds = DB::table('assessment_activities')->where('grading_component_id', $component->id)->select('id');
            $scoreIds = DB::table('student_scores')->whereIn('assessment_activity_id', $activityIds)->select('id');
            DB::table('score_changes')->whereIn('student_score_id', $scoreIds)->delete();
            DB::table('student_scores')->whereIn('assessment_activity_id', $activityIds)->delete();
            $component->delete();
        });

        return redirect()->route('grading.show', $classRecord)->with('status', 'Grading component, its activities and their scores deleted.');
    }
}
