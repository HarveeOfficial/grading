<?php

namespace App\Http\Controllers;

use App\Gradebook;
use App\Http\Requests\SaveStudentScoreRequest;
use App\Models\AssessmentActivity;
use App\Models\ClassRecord;
use App\Models\ScoreChange;
use App\Models\Student;
use App\Models\StudentScore;
use App\ScoreValue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentScoreController extends Controller
{
    public function index(Request $request, ClassRecord $classRecord, Gradebook $gradebook): View
    {
        $selection = $request->validate(['student' => ['nullable', 'integer', 'min:1']])['student'] ?? null;
        $classRecord->load(['subject', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->students()->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')->get();
        $selectedIndex = $selection === null ? 0 : $students->search(fn ($student) => $student->id === (int) $selection);
        if ($selection !== null && $selectedIndex === false) {
            abort(404);
        }
        $student = $students->get($selectedIndex);
        $scores = $student === null
            ? collect()
            : StudentScore::query()->where('class_record_student_id', $student->pivot->id)->get();
        $grade = $student === null ? null : $gradebook->calculate($periods, $scores, (float) ($classRecord->gradingTemplate?->base_grade ?? 50));
        $previousStudent = $student === null ? null : $students->get($selectedIndex - 1);
        $nextStudent = $student === null ? null : $students->get($selectedIndex + 1);

        return view('scores.index', compact('classRecord', 'periods', 'students', 'student', 'scores', 'grade', 'previousStudent', 'nextStudent'));
    }

    public function summary(ClassRecord $classRecord, Gradebook $gradebook): View
    {
        $classRecord->load(['subject', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->students()->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')->paginate(15)->withQueryString();
        $gradesByStudent = $this->gradesByStudent($classRecord, $periods, $students->getCollection(), $gradebook);

        return view('scores.summary', compact('classRecord', 'students', 'gradesByStudent'));
    }

    public function exportSummary(ClassRecord $classRecord, Gradebook $gradebook): StreamedResponse
    {
        $classRecord->load(['subject', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->students()->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')->get();
        $gradesByStudent = $this->gradesByStudent($classRecord, $periods, $students, $gradebook);
        $safe = fn (?string $text): string => $text !== null && preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : (string) $text;
        $format = fn (?float $number): string => $number === null ? '' : rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');

        return response()->streamDownload(function () use ($students, $gradesByStudent, $safe, $format): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Student Number', 'Last Name', 'First Name', 'Midterm', 'Final', 'Overall', 'Exceptions', 'Remarks'], ',', '"', '');
            foreach ($students as $student) {
                $grades = $gradesByStudent[$student->id];
                $midterm = $grades['periods']['midterm'];
                $final = $grades['periods']['final'];
                $exceptions = [];
                foreach (['midterm', 'final'] as $periodName) {
                    if ($grades['periods'][$periodName]['missing']) {
                        $exceptions[] = ucfirst($periodName).': Missing score(s).';
                    }
                }
                fputcsv($out, [
                    $safe($student->student_number), $safe($student->last_name), $safe($student->first_name),
                    $midterm['grade'] === null ? $midterm['status'] : $format($midterm['grade']),
                    $final['grade'] === null ? $final['status'] : $format($final['grade']),
                    $format($grades['overall']['grade']), implode('; ', $exceptions), $grades['overall']['remark'],
                ], ',', '"', '');
            }
            fclose($out);
        }, 'grade-summary-'.Str::slug($classRecord->subject->code).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportRecord(ClassRecord $classRecord, Gradebook $gradebook): StreamedResponse
    {
        $classRecord->load(['subject', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->students()->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')->get();
        $gradesByStudent = $this->gradesByStudent($classRecord, $periods, $students, $gradebook);
        $scoreMap = StudentScore::query()
            ->join('class_record_students', 'class_record_students.id', '=', 'student_scores.class_record_student_id')
            ->where('class_record_students.class_record_id', $classRecord->id)
            ->select('student_scores.*', 'class_record_students.student_id')
            ->get()->keyBy(fn ($score) => $score->student_id.'-'.$score->assessment_activity_id);
        $safe = fn (?string $text): string => $text !== null && preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : (string) $text;
        $format = fn (mixed $number): string => $number === null ? '' : rtrim(rtrim(number_format((float) $number, 6, '.', ''), '0'), '.');

        return response()->streamDownload(function () use ($periods, $students, $gradesByStudent, $scoreMap, $safe, $format): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $header = ['Student Number', 'Last Name', 'First Name'];
            foreach ($periods as $period) {
                foreach ($period->gradingComponents as $component) {
                    $label = $safe(ucfirst($period->name).' - '.$component->name);
                    foreach ($component->assessmentActivities as $activity) {
                        $header[] = $label.' - '.$safe($activity->name).' (/'.$format($activity->maximum).')';
                    }
                    array_push($header, $label.' Raw', $label.' Max', $label.' Weighted ('.$format($component->weight).'%)');
                }
                $header[] = ucfirst($period->name).' Grade';
                $header[] = ucfirst($period->name).' Exception';
            }
            array_push($header, 'Overall', 'Overall Exception', 'Remarks');
            fputcsv($out, $header, ',', '"', '');

            foreach ($students as $student) {
                $grades = $gradesByStudent[$student->id];
                $row = [$safe($student->student_number), $safe($student->last_name), $safe($student->first_name)];
                foreach ($periods as $period) {
                    $periodGrades = $grades['periods'][$period->name] ?? null;
                    foreach ($period->gradingComponents as $component) {
                        foreach ($component->assessmentActivities as $activity) {
                            $row[] = $format($scoreMap->get($student->id.'-'.$activity->id)?->value);
                        }
                        $result = $periodGrades['components'][$component->id] ?? [];
                        array_push($row, $format($result['raw'] ?? null), $format($result['maximum'] ?? null), $format($result['weighted'] ?? null));
                    }
                    $row[] = $periodGrades === null ? '' : ($periodGrades['grade'] === null ? $periodGrades['status'] : $format($periodGrades['grade']));
                    $row[] = ($periodGrades['missing'] ?? false) ? 'Missing score(s).' : '';
                }
                array_push($row, $format($grades['overall']['grade']), $grades['overall']['missing'] ? 'Missing score(s).' : '', $grades['overall']['remark']);
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, 'class-record-'.Str::slug($classRecord->subject->code).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
        $classRecord->load(['subject', 'gradingTemplate']);
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->students()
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
            ->select('score_changes.created_at', 'score_changes.old_value', 'score_changes.new_value', 'students.student_number', 'students.first_name', 'students.last_name', 'grading_periods.name as period_name', 'grading_components.name as component_name', 'assessment_activities.name as activity_name', 'users.name as user_name')
            ->orderByDesc('score_changes.id')->paginate(30);

        return view('scores.history', compact('classRecord', 'changes'));
    }

    public function store(SaveStudentScoreRequest $request, ClassRecord $classRecord, Student $student, AssessmentActivity $assessmentActivity, Gradebook $gradebook): JsonResponse|RedirectResponse
    {
        $value = $request->validated('score');
        $result = DB::transaction(function () use ($classRecord, $student, $assessmentActivity, $request, $value, $gradebook): array {
            $record = ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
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
