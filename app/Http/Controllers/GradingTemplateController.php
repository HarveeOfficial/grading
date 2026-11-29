<?php

namespace App\Http\Controllers;

use App\Models\ClassRecord;
use App\Models\GradingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GradingTemplateController extends Controller
{
    public function show(ClassRecord $classRecord): View
    {
        $classRecord->load(['subject', 'gradingTemplate.periods.gradingComponents.assessmentActivities']);

        return view('grading.show', compact('classRecord'));
    }

    public function store(ClassRecord $classRecord): RedirectResponse
    {
        $created = DB::transaction(function () use ($classRecord): bool {
            $record = ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            if ($record->gradingTemplate()->exists()) {
                return false;
            }

            $template = $record->gradingTemplate()->create();
            $template->periods()->createMany([
                ['name' => GradingPeriod::MIDTERM],
                ['name' => GradingPeriod::FINAL],
            ]);

            return true;
        });

        return redirect()->route('grading.show', $classRecord)
            ->with('status', $created ? 'Grading configuration created.' : 'Grading configuration already exists.');
    }
}
