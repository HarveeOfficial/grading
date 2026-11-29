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
        $deleted = DB::transaction(function () use ($classRecord, $gradingComponent): bool {
            ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            $component = $gradingComponent->refresh();
            if ($component->assessmentActivities()->whereHas('scores')->exists()) {
                return false;
            }
            $component->delete();

            return true;
        });

        return redirect()->route('grading.show', $classRecord)->with(
            $deleted ? 'status' : 'error',
            $deleted ? 'Grading component and its activities deleted.' : 'This component contains score history and cannot be deleted.',
        );
    }
}
