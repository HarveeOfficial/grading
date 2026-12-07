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
        $search = $filters['search'] ?? null;
        $records = ClassRecord::query()
            ->with(['teacher', 'academicYear', 'semester', 'subject', 'section.course', 'section.yearLevel'])
            ->withCount('students')
            ->when(! $request->user()->isAdministrator(), fn ($query) => $query->where('teacher_id', $request->user()->id))
            ->when($search !== null && $search !== '', fn ($query) => $query->whereHas('subject', fn ($query) => $query
                ->where(fn ($query) => $query->where('code', 'like', '%'.$search.'%')
                    ->orWhere('title', 'like', '%'.$search.'%'))))
            ->when($filters['subject_id'] ?? null, fn ($query, $subject) => $query->where('subject_id', $subject))
            ->when($filters['section_id'] ?? null, fn ($query, $section) => $query->where('section_id', $section))
            ->when($filters['academic_year_id'] ?? null, fn ($query, $year) => $query->where('academic_year_id', $year))
            ->when($filters['semester_id'] ?? null, fn ($query, $semester) => $query->where('semester_id', $semester))
            ->join('sections', 'sections.id', '=', 'class_records.section_id')
            ->join('courses', 'courses.id', '=', 'sections.course_id')
            ->join('year_levels', 'year_levels.id', '=', 'sections.year_level_id')
            ->select('class_records.*')
            ->orderBy('courses.code')
            ->orderBy('year_levels.name')
            ->orderBy('sections.name')
            ->orderBy('class_records.id')
            ->paginate(20)->withQueryString();
        $subjects = Subject::query()
            ->when(! $request->user()->isAdministrator(), fn ($query) => $query->whereIn('id', ClassRecord::query()
                ->where('teacher_id', $request->user()->id)
                ->select('subject_id')))
            ->orderBy('code')
            ->get();

        return view('class-records.index', [
            'records' => $records,
            'filters' => $filters,
            'sections' => Section::orderedForSelection(),
            'subjects' => $subjects,
            'years' => AcademicYear::orderBy('name')->get(),
            'semesters' => Semester::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ClassRecord::class);

        return view('class-records.create', [
            'years' => AcademicYear::orderBy('name')->get(),
            'semesters' => Semester::orderBy('name')->get(),
            'subjects' => Subject::orderBy('code')->get(),
            'sections' => Section::orderedForSelection(),
        ]);
    }

    public function store(StoreClassRecordRequest $request): RedirectResponse
    {
        $record = new ClassRecord($request->validated());
        $record->teacher_id = $request->user()->id;
        try {
            $record->save();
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
        $students = $classRecord->students()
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
            $student = Student::query()->where('section_id', $record->section_id)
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
            $ids = Student::query()->where('section_id', $record->section_id)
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
