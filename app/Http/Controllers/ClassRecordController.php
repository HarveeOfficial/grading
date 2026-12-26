<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClassRecordRequest;
use App\Models\AcademicYear;
use App\Models\ClassRecord;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClassRecordController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ClassRecord::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);
        $period = DB::table('current_academic_period')->where('id', 1)->first();
        $hasPeriodFilter = $request->query->has('academic_year_id') || $request->query->has('semester_id');
        if (! $request->query->has('academic_year_id')) {
            $filters['academic_year_id'] = $period?->academic_year_id;
        }
        if (! $request->query->has('semester_id')) {
            $filters['semester_id'] = $period?->semester_id;
        }
        $periodNotConfigured = ! $period?->academic_year_id || ! $period?->semester_id;
        $search = $filters['search'] ?? null;
        $records = ClassRecord::query()
            ->with(['teacher', 'academicYear', 'semester', 'subject', 'section.course', 'section.yearLevel'])
            ->when($request->user()->isDepartmentAdmin(), fn ($query) => $query->where('class_records.department_id', $request->user()->department_id)->whereHas('teacher', fn ($query) => $query->where('department_id', $request->user()->department_id)))
            ->when($request->user()->isTeacher(), fn ($query) => $query->where('teacher_id', $request->user()->id)->where('class_records.department_id', $request->user()->department_id))
            ->when($search !== null && $search !== '', fn ($query) => $query->whereHas('subject', fn ($query) => $query
                ->where(fn ($query) => $query->where('code', 'like', '%'.$search.'%')
                    ->orWhere('title', 'like', '%'.$search.'%'))))
            ->when($filters['subject_id'] ?? null, fn ($query, $subject) => $query->where('subject_id', $subject))
            ->when($filters['section_id'] ?? null, fn ($query, $section) => $query->where('section_id', $section))
            ->when($filters['academic_year_id'] ?? null, fn ($query, $year) => $query->where('academic_year_id', $year))
            ->when($filters['semester_id'] ?? null, fn ($query, $semester) => $query->where('semester_id', $semester))
            ->when($periodNotConfigured && ! $hasPeriodFilter, fn ($query) => $query->whereRaw('1 = 0'))
            ->join('sections', 'sections.id', '=', 'class_records.section_id')
            ->join('courses', 'courses.id', '=', 'sections.course_id')
            ->join('year_levels', 'year_levels.id', '=', 'sections.year_level_id')
            ->select('class_records.*')
            ->withCount(['students' => fn ($query) => $query->when(! $request->user()->isAdministrator(), fn ($query) => $query->where('students.department_id', $request->user()->department_id))])
            ->orderBy('courses.code')
            ->orderBy('year_levels.name')
            ->orderBy('sections.name')
            ->orderBy('class_records.id')
            ->paginate(20)->withQueryString();
        $subjects = Subject::query()
            ->when($request->user()->isTeacher(), fn ($query) => $query->whereIn('id', ClassRecord::query()
                ->where('teacher_id', $request->user()->id)->where('department_id', $request->user()->department_id)
                ->select('subject_id')))
            ->when($request->user()->isDepartmentAdmin(), fn ($query) => $query->whereIn('id', ClassRecord::query()->where('department_id', $request->user()->department_id)->whereHas('teacher', fn ($query) => $query->where('department_id', $request->user()->department_id))->select('subject_id')))
            ->orderBy('code')
            ->get();

        return view('class-records.index', [
            'records' => $records,
            'filters' => $filters,
            'sections' => Section::orderedForSelection(),
            'subjects' => $subjects,
            'years' => AcademicYear::orderBy('name')->get(),
            'semesters' => Semester::orderBy('name')->get(),
            'periodNotConfigured' => $periodNotConfigured,
            'exportRecords' => ClassRecord::availableForExport($request->user()),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ClassRecord::class);

        return view('class-records.create', [
            'years' => AcademicYear::orderBy('name')->get(),
            'semesters' => Semester::orderBy('name')->get(),
            'subjects' => Subject::where('department_id', auth()->user()->department_id)->when(
                auth()->user()->department_id === null,
                fn ($query) => $query->whereRaw('1 = 0')
            )->orderBy('code')->get(),
            'sections' => Section::orderedForSelection(),
            'teachers' => auth()->user()->isDepartmentAdmin() ? User::where('role', User::ROLE_TEACHER)->where('department_id', auth()->user()->department_id)->orderBy('name')->get() : collect(),
        ]);
    }

    public function store(StoreClassRecordRequest $request): RedirectResponse
    {
        try {
            $record = DB::transaction(function () use ($request): ClassRecord {
                $teacherId = $request->user()->isDepartmentAdmin() ? $request->validated('teacher_id') : $request->user()->id;
                $teacher = User::query()->lockForUpdate()->findOrFail($teacherId);
                if (! $teacher->isTeacher() || $teacher->department_id !== $request->user()->department_id
                    || ! Section::query()->whereKey($request->validated('section_id'))->where('department_id', $teacher->department_id)->exists()) {
                    throw ValidationException::withMessages(['section_id' => 'The teacher and section must belong to your department.']);
                }
                if (! Subject::query()->whereKey($request->validated('subject_id'))->where('department_id', $teacher->department_id)->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages(['subject_id' => 'The selected subject must belong to your department.']);
                }
                $record = new ClassRecord($request->validated());
                $record->teacher_id = $teacher->id;
                $record->department_id = $teacher->department_id;
                $record->save();

                return $record;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'section_id' => 'You already have a class record for this subject, section, year, and semester.',
            ]);
        }

        return redirect()->route('class-records.show', $record)->with('status', 'Class record created.');
    }

    public function show(Request $request, ClassRecord $classRecord): View
    {
        Gate::authorize('view', $classRecord);
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '';
        $classRecord->load(['teacher', 'academicYear', 'semester', 'subject', 'section.course', 'section.yearLevel']);
        $students = $classRecord->studentsVisibleTo($request->user())
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('students.student_number', 'like', '%'.$search.'%')
                ->orWhere('students.first_name', 'like', '%'.$search.'%')
                ->orWhere('students.middle_name', 'like', '%'.$search.'%')
                ->orWhere('students.last_name', 'like', '%'.$search.'%')))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('students.id')
            ->paginate(20)->withQueryString();

        return view('class-records.show', compact('classRecord', 'students', 'search'));
    }

    public function enroll(Request $request, ClassRecord $classRecord): RedirectResponse
    {
        Gate::authorize('update', $classRecord);
        $data = $request->validate(['student_number' => ['required', 'string', 'max:50']]);

        DB::transaction(function () use ($classRecord, $data): void {
            $record = ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            Gate::forUser(auth()->user()->fresh())->authorize('update', $record);
            $student = Student::query()->where('section_id', $record->section_id)
                ->where('department_id', $record->department_id)
                ->where('student_number', $data['student_number'])->lockForUpdate()->first();
            if ($student === null) {
                throw ValidationException::withMessages(['student_number' => 'No active student with this number is assigned to this section.']);
            }
            if ($record->students()->whereKey($student->id)->exists()) {
                throw ValidationException::withMessages(['student_number' => 'This student is already enrolled in this class record.']);
            }
            $record->students()->attach($student->id);
        });

        return back()->with('status', 'Student enrolled.');
    }

    public function enrollSection(ClassRecord $classRecord): RedirectResponse
    {
        Gate::authorize('update', $classRecord);
        $count = DB::transaction(function () use ($classRecord): int {
            $record = ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            Gate::forUser(auth()->user()->fresh())->authorize('update', $record);
            $ids = Student::query()->where('section_id', $record->section_id)
                ->where('department_id', $record->department_id)
                ->lockForUpdate()->pluck('id');
            $enrolled = $record->students()->pluck('students.id');
            $newIds = $ids->diff($enrolled)->values()->all();
            $record->students()->attach($newIds);

            return count($newIds);
        });

        return back()->with('status', $count.' student(s) enrolled from the current section.');
    }

    public function removeStudent(ClassRecord $classRecord, Student $student): RedirectResponse
    {
        Gate::authorize('update', $classRecord);
        DB::transaction(function () use ($classRecord, $student): void {
            $record = ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
            Gate::forUser(auth()->user()->fresh())->authorize('update', $record);
            abort_unless($student->department_id === $record->department_id, 404);
            $enrollment = DB::table('class_record_students')->where('class_record_id', $record->id)
                ->where('student_id', $student->id)->first();
            abort_if($enrollment === null, 404);
            $scoreIds = StudentScore::query()->where('class_record_student_id', $enrollment->id)->select('id');
            DB::table('score_changes')->whereIn('student_score_id', $scoreIds)->delete();
            StudentScore::query()->where('class_record_student_id', $enrollment->id)->delete();

            $record->students()->detach($student->id);
        });

        return back()->with('status', 'Student and their scores removed from the class record.');
    }
}
