<?php

namespace App\Http\Controllers;

use App\Gradebook;
use App\Models\Student;
use App\Models\StudentScore;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StudentPortalController extends Controller
{
    public function password(Request $request): View|RedirectResponse
    {
        if (! Auth::guard('student')->user()->must_change_password) {
            return redirect()->route('student.scores');
        }

        return view('student-portal.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $student = Auth::guard('student')->user();
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults(), function (string $attribute, mixed $value, Closure $fail) use ($student): void {
                if (! is_string($value)) {
                    return;
                }
                if (hash_equals($student->student_number, $value)) {
                    $fail('The new password must be different from your student ID.');
                }
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('The password must be at most 72 bytes and cannot contain null characters.');
                }
            }],
        ]);

        $passwordHash = DB::transaction(function () use ($student, $data, $request): string {
            $locked = Student::query()->lockForUpdate()->findOrFail($student->id);
            abort_unless(
                hash_equals(hash('sha256', $locked->password ?? ''), (string) $request->session()->get('student_password_hash', '')),
                409,
                'Your password has changed. Please log in again.',
            );
            abort_unless($locked->must_change_password, 409, 'Your password has already been changed. Please log in again.');
            $locked->password = Hash::make($data['password']);
            $locked->must_change_password = false;
            $locked->save();

            return $locked->password;
        });

        $request->session()->regenerate();
        $request->session()->put('student_password_hash', hash('sha256', $passwordHash));

        return redirect()->route('student.scores')->with('status', 'Your password has been changed.');
    }

    public function scores(Gradebook $gradebook): View
    {
        $student = Auth::guard('student')->user();
        $records = $student->classRecords()
            ->with(['subject', 'academicYear', 'semester', 'gradingTemplate', 'gradingPeriods.gradingComponents.assessmentActivities'])
            ->orderBy('class_records.id')->get();
        $scoresByEnrollment = StudentScore::query()
            ->whereIn('class_record_student_id', $records->pluck('pivot.id'))
            ->get()->groupBy('class_record_student_id');

        $classes = $records->map(function ($record) use ($scoresByEnrollment, $gradebook): array {
            $scores = $scoresByEnrollment->get($record->pivot->id, collect());

            return [
                'record' => $record,
                'scores' => $scores->keyBy('assessment_activity_id'),
                'grade' => $gradebook->calculate($record->gradingPeriods, $scores, (float) ($record->gradingTemplate?->base_grade ?? 50)),
            ];
        });

        return view('student-portal.scores', compact('student', 'classes'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('student')->logout();
        $request->session()->forget('student_password_hash');
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
