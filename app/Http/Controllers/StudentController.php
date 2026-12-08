<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportStudentsRequest;
use App\Http\Requests\SaveStudentRequest;
use App\Models\Section;
use App\Models\Student;
use App\StudentImporter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,archived'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
        ]);
        $search = $filters['search'] ?? null;
        $status = $filters['status'] ?? 'active';
        $students = Student::query()->with(['section.course', 'section.yearLevel'])
            ->when($status === 'archived', fn ($query) => $query->onlyTrashed())
            ->when($filters['section_id'] ?? null, fn ($query, $section) => $query->where('section_id', $section))
            ->when($search !== null && $search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('student_number', 'like', '%'.$search.'%')
                ->orWhere('first_name', 'like', '%'.$search.'%')
                ->orWhere('middle_name', 'like', '%'.$search.'%')
                ->orWhere('last_name', 'like', '%'.$search.'%')))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->paginate(20)->withQueryString();

        $sections = Section::orderedForSelection();

        return view('students.index', compact('students', 'status', 'sections'));
    }

    public function create(): View
    {
        return view('students.form', ['student' => new Student, 'sections' => Section::orderedForSelection()]);
    }

    public function store(SaveStudentRequest $request): RedirectResponse
    {
        $this->save(new Student, $request->validated());

        return redirect()->route('students.index')->with('status', 'Student added.');
    }

    public function edit(Student $student): View
    {
        return view('students.form', ['student' => $student, 'sections' => Section::orderedForSelection()]);
    }

    public function update(SaveStudentRequest $request, Student $student): RedirectResponse
    {
        $this->save($student, $request->validated());

        return redirect()->route('students.index')->with('status', 'Student updated.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()->route('students.index')->with('status', 'Student archived.');
    }

    public function restore(Student $student): RedirectResponse
    {
        abort_unless($student->trashed(), 404);
        $student->restore();

        return redirect()->route('students.index', ['status' => 'archived'])->with('status', 'Student restored.');
    }

    public function importForm(): View
    {
        return view('students.import', ['sections' => Section::orderedForSelection()]);
    }

    public function import(ImportStudentsRequest $request, StudentImporter $importer): RedirectResponse
    {
        $sectionId = $request->validated('section_id');
        $report = $importer->import($request->file('file'), $sectionId === null ? null : (int) $sectionId);

        return redirect()->route('students.import')->with('import_report', $report);
    }

    private function save(Student $student, array $data): void
    {
        $password = $data['password'] ?? null;
        unset($data['password']);
        if ($password !== null) {
            $student->password = Hash::make($password);
        }

        try {
            $student->fill($data)->save();
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'student_number' => 'This student number is already in use, including by archived students.',
            ]);
        }
    }
}
