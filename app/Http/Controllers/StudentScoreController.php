<?php

namespace App\Http\Controllers;

use App\ClassRecordSpreadsheetExporter;
use App\Gradebook;
use App\Http\Requests\SaveStudentScoreRequest;
use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\ScoreChange;
use App\Models\Student;
use App\Models\StudentScore;
use App\ScoreValue;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentScoreController extends Controller
{
    public function redirectLegacyEntry(ClassRecord $classRecord): RedirectResponse
    {
        return redirect()->route('scores.excel', $classRecord);
    }

    public function summary(ClassRecord $classRecord, Gradebook $gradebook): View
    {
        $classRecord->load(['subject', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->studentsVisibleTo(auth()->user())->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')->paginate(15)->withQueryString();
        $gradesByStudent = $this->gradesByStudent($classRecord, $periods, $students->getCollection(), $gradebook);

        return view('scores.summary', compact('classRecord', 'students', 'gradesByStudent'));
    }

    public function exportSummaryPdf(ClassRecord $classRecord, Gradebook $gradebook): Response
    {
        $data = $this->summaryExportData($classRecord, $gradebook);

        return Pdf::loadView('scores.summary-pdf', [
            'classRecord' => $classRecord,
            ...$data,
        ])->setPaper('a4', 'portrait')->download('grade-summary-'.Str::slug($classRecord->subject->code).'.pdf');
    }

    /**
     * @return array{students: Collection<int, Student>, gradesByStudent: array<int, array<string, mixed>>}
     */
    private function summaryExportData(ClassRecord $classRecord, Gradebook $gradebook): array
    {
        $classRecord->load(['subject', 'section.course', 'section.yearLevel', 'academicYear', 'semester', 'teacher', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->studentsVisibleTo(auth()->user())->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')->get();

        return [
            'students' => $students,
            'gradesByStudent' => $this->gradesByStudent($classRecord, $periods, $students, $gradebook),
        ];
    }

    public function exportRecord(ClassRecord $classRecord, Gradebook $gradebook, ClassRecordSpreadsheetExporter $exporter): StreamedResponse
    {
        $spreadsheet = $this->appendRecordToWorkbook($classRecord, $gradebook, $exporter);
        $parts = [
            $classRecord->subject->code,
            $classRecord->section->course->code,
            $classRecord->section->yearLevel->name,
            $classRecord->section->name,
            $classRecord->academicYear->name,
            $classRecord->semester->name,
        ];
        $parts = array_map(fn (string $part): string => rtrim(substr(Str::slug($part), 0, 24), '-'), $parts);
        $filename = implode('-', array_filter($parts, fn (string $part): bool => $part !== ''));

        return $this->streamSpreadsheet($spreadsheet, 'class-record-'.$filename.'.xlsx');
    }

    public function exportSelectedRecords(Request $request, Gradebook $gradebook, ClassRecordSpreadsheetExporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', ClassRecord::class);
        $validated = $request->validate([
            'class_record_ids' => ['required', 'array', 'min:1'],
            'class_record_ids.*' => ['required', 'integer', 'distinct'],
        ]);
        $records = ClassRecord::query()->with('teacher')->whereIn('id', $validated['class_record_ids'])->orderBy('id')->get();
        abort_unless($records->count() === count($validated['class_record_ids']), 404);
        foreach ($records as $record) {
            Gate::authorize('view', $record);
        }

        $spreadsheet = null;
        foreach ($records as $record) {
            $spreadsheet = $this->appendRecordToWorkbook($record, $gradebook, $exporter, $spreadsheet, true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamSpreadsheet($spreadsheet, 'class-records.xlsx');
    }

    private function appendRecordToWorkbook(ClassRecord $classRecord, Gradebook $gradebook, ClassRecordSpreadsheetExporter $exporter, ?Spreadsheet $spreadsheet = null, bool $useClassTitle = false): Spreadsheet
    {
        $classRecord->load(['subject', 'section.course', 'section.yearLevel', 'academicYear', 'semester', 'teacher', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->studentsVisibleTo(auth()->user())->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')->get();
        $gradesByStudent = $this->gradesByStudent($classRecord, $periods, $students, $gradebook);
        $scoreMap = StudentScore::query()
            ->join('class_record_students', 'class_record_students.id', '=', 'student_scores.class_record_student_id')
            ->where('class_record_students.class_record_id', $classRecord->id)
            ->whereIn('class_record_students.student_id', $students->pluck('id'))
            ->select('student_scores.*', 'class_record_students.student_id')
            ->get()->keyBy(fn ($score) => $score->student_id.'-'.$score->assessment_activity_id);

        return $exporter->record($classRecord, $periods, $students, $gradesByStudent, $scoreMap, $spreadsheet, $useClassTitle);
    }

    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function gradesByStudent(ClassRecord $classRecord, Collection $periods, Collection $students, Gradebook $gradebook): array
    {
        $gradesByStudent = [];
        foreach ($students as $student) {
            $scores = StudentScore::query()->where('class_record_student_id', $student->pivot->id)->get();
            $gradesByStudent[$student->id] = $gradebook->calculate($periods, $scores, (float) ($classRecord->gradingTemplate?->base_grade ?? 50));
        }

        return $gradesByStudent;
    }

    public function excel(Request $request, ClassRecord $classRecord, Gradebook $gradebook): View
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '';
        $classRecord->load(['subject', 'section.course', 'section.yearLevel', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->studentsVisibleTo($request->user())
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('students.student_number', 'like', '%'.$search.'%')
                ->orWhere('students.first_name', 'like', '%'.$search.'%')
                ->orWhere('students.middle_name', 'like', '%'.$search.'%')
                ->orWhere('students.last_name', 'like', '%'.$search.'%')))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')
            ->paginate(15)->withQueryString();
        $gradesByStudent = $this->gradesByStudent($classRecord, $periods, $students->getCollection(), $gradebook);

        $scores = StudentScore::query()
            ->join('class_record_students', 'class_record_students.id', '=', 'student_scores.class_record_student_id')
            ->where('class_record_students.class_record_id', $classRecord->id)
            ->whereIn('class_record_students.student_id', $students->pluck('id'))
            ->select('student_scores.*', 'class_record_students.student_id')
            ->get();

        return view('scores.excel-view', compact('classRecord', 'periods', 'students', 'scores', 'gradesByStudent', 'search'));
    }

    public function history(ClassRecord $classRecord): View
    {
        $changes = DB::table('score_changes')
            ->join('student_scores', 'student_scores.id', '=', 'score_changes.student_score_id')
            ->join('class_record_students', 'class_record_students.id', '=', 'student_scores.class_record_student_id')
            ->join('students', 'students.id', '=', 'class_record_students.student_id')
            ->join('assessment_activities', 'assessment_activities.id', '=', 'student_scores.assessment_activity_id')
            ->join('grading_components', 'grading_components.id', '=', 'assessment_activities.grading_component_id')
            ->join('grading_periods', 'grading_periods.id', '=', 'grading_components.grading_period_id')
            ->join('users', 'users.id', '=', 'score_changes.user_id')
            ->where('class_record_students.class_record_id', $classRecord->id)
            ->when(! auth()->user()->isAdministrator(), fn ($query) => $query->where('students.department_id', $classRecord->department_id))
            ->select('score_changes.created_at', 'score_changes.old_value', 'score_changes.new_value', 'students.student_number', 'students.first_name', 'students.last_name', 'grading_periods.name as period_name', 'grading_components.name as component_name', 'assessment_activities.name as activity_name', 'users.name as user_name')
            ->orderByDesc('score_changes.id')->paginate(30);

        return view('scores.history', compact('classRecord', 'changes'));
    }

    public function store(SaveStudentScoreRequest $request, ClassRecord $classRecord, Student $student, AssessmentActivity $assessmentActivity, Gradebook $gradebook): JsonResponse|RedirectResponse
    {
        $value = $request->validated('score');
        $result = DB::transaction(function () use ($classRecord, $student, $assessmentActivity, $request, $value, $gradebook): array {
            $record = ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            Gate::forUser($request->user()->fresh())->authorize('update', $record);
            abort_unless($student->department_id === $record->department_id, 404);
            $activity = AssessmentActivity::query()->whereKey($assessmentActivity->id)
                ->whereHas('component.period.template', fn ($query) => $query->where('class_record_id', $record->id))
                ->firstOrFail();
            $enrollment = DB::table('class_record_students')->where('class_record_id', $record->id)
                ->where('student_id', $student->id)->first();
            abort_if($enrollment === null, 404);

            if ($value !== null) {
                $scaled = ScoreValue::scaled((string) $value);
                if ($scaled > ScoreValue::scaled((string) $activity->maximum)) {
                    throw ValidationException::withMessages(['score' => 'The score cannot exceed the activity maximum.']);
                }
                if ($scaled < 0 && ! $activity->allow_negative) {
                    throw ValidationException::withMessages(['score' => 'Negative scores are not allowed for this activity.']);
                }
            }

            $score = StudentScore::query()->where('class_record_student_id', $enrollment->id)
                ->where('assessment_activity_id', $activity->id)->first();
            $oldValue = $score?->value;
            $changed = $oldValue === null
                ? $value !== null
                : ($value === null || ScoreValue::scaled($oldValue) !== ScoreValue::scaled((string) $value));
            if ($changed) {
                if ($score === null) {
                    $score = new StudentScore;
                    $score->class_record_student_id = $enrollment->id;
                    $score->assessment_activity_id = $activity->id;
                }
                $score->value = $value;
                $score->save();
                $change = new ScoreChange;
                $change->student_score_id = $score->id;
                $change->user_id = $request->user()->id;
                $change->old_value = $oldValue;
                $change->new_value = $value;
                $change->save();
            }

            $periods = $record->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
            $scores = StudentScore::query()->where('class_record_student_id', $enrollment->id)->get();

            return $gradebook->calculate($periods, $scores, (float) ($record->gradingTemplate?->base_grade ?? 50));
        });

        if ($request->expectsJson()) {
            return response()->json(['grades' => $result, 'score' => $value]);
        }

        return back()->with('status', 'Score saved.');
    }
}
