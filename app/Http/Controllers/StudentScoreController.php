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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentScoreController extends Controller
{
    public function index(ClassRecord $classRecord, Gradebook $gradebook): View
    {
        $classRecord->load('subject');
        $periods = $classRecord->gradingPeriods()->with('gradingComponents.assessmentActivities')->orderBy('id')->get();
        $students = $classRecord->students()->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')->paginate(20);
        $scores = StudentScore::query()->whereIn('class_record_student_id', $students->pluck('pivot.id'))->get()->groupBy('class_record_student_id');
        $grades = [];
        foreach ($students as $student) {
            $grades[$student->id] = $gradebook->calculate($periods, $scores->get($student->pivot->id, collect()));
        }

        return view('scores.index', compact('classRecord', 'periods', 'students', 'scores', 'grades'));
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

            return $gradebook->calculate($periods, $scores);
        });

        if ($request->expectsJson()) {
            return response()->json(['grades' => $result, 'score' => $value]);
        }

        return back()->with('status', 'Score saved.');
    }
}
