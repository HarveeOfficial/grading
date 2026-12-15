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
            'gradingTemplate.periods.gradingComponents.assessmentActivities' => fn ($query) => $query->withCount(['scores' => fn ($query) => $query
                ->when(! auth()->user()->isAdministrator(), fn ($query) => $query->whereIn('class_record_student_id', DB::table('class_record_students')
                    ->join('students', 'students.id', '=', 'class_record_students.student_id')
                    ->where('class_record_students.class_record_id', $classRecord->id)
                    ->where('students.department_id', $classRecord->department_id)
                    ->select('class_record_students.id')))]),
        ]);

        return view('grading.show', compact('classRecord'));
    }

    public function store(ClassRecord $classRecord): RedirectResponse
    {
        $created = DB::transaction(function () use ($classRecord): bool {
            $record = $this->lockGradingRecord($classRecord);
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
            $record = $this->lockGradingRecord($classRecord);
            /** @var GradingTemplate $template */
            $template = $record->gradingTemplate()->firstOrFail();
            $template->base_grade = $data['base_grade'];
            $template->save();
        });

        return redirect()->route('grading.show', $classRecord)->with('status', 'Grading base updated.');
    }
}
