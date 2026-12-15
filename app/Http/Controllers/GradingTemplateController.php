<?php

namespace App\Http\Controllers;

use App\Models\ClassRecord;
use App\Models\GradingPeriod;
use App\Models\GradingTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GradingTemplateController extends Controller
{
    public function show(ClassRecord $classRecord): View
    {
        $classRecord->load([
            'subject',
            'gradingTemplate.periods.gradingComponents.assessmentActivities' => fn ($query) => $query->withCount('scores'),
        ]);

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

    public function update(Request $request, ClassRecord $classRecord): RedirectResponse
    {
        $data = $request->validate([
            'base_grade' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($classRecord, $data): void {
            $record = ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            /** @var GradingTemplate $template */
            $template = $record->gradingTemplate()->firstOrFail();
            $template->base_grade = $data['base_grade'];
            $template->save();
        });

        return redirect()->route('grading.show', $classRecord)->with('status', 'Grading base updated.');
    }
}
