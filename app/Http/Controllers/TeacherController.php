<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTeacherRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $teachers = User::query()
            ->where(fn ($query) => $query->where('role', User::ROLE_TEACHER)->orWhereNull('role'))
            ->when($request->user()->isDepartmentAdmin(), fn ($query) => $query->where('department_id', $request->user()->department_id))
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('teachers.index', compact('teachers'));
    }

    public function create(): View
    {
        return view('teachers.form', ['teacher' => new User, 'departments' => Department::orderBy('name')->get()]);
    }

    public function store(SaveTeacherRequest $request): RedirectResponse
    {
        $teacher = new User;
        $teacher->fill($request->safe()->only(['name', 'email', 'password']));
        $teacher->role = User::ROLE_TEACHER;
        $teacher->department_id = $request->user()->isDepartmentAdmin() ? $request->user()->department_id : $request->validated('department_id');
        $teacher->save();

        return redirect()->route('teachers.index')->with('status', 'Teacher account created.');
    }

    public function edit(User $teacher): View
    {
        $this->ensureManageable($teacher);

        return view('teachers.form', ['teacher' => $teacher, 'departments' => Department::orderBy('name')->get()]);
    }

    public function update(SaveTeacherRequest $request, User $teacher): RedirectResponse
    {
        DB::transaction(function () use ($request, $teacher): void {
            $teacher = User::query()->lockForUpdate()->findOrFail($teacher->id);
            $this->ensureManageable($teacher);
            $teacher->fill($request->safe()->only(['name', 'email']));

            if ($teacher->isDirty('email')) {
                $teacher->email_verified_at = null;
            }
            if ($request->filled('password')) {
                $teacher->password = $request->validated('password');
            }
            $teacher->role = User::ROLE_TEACHER;
            if ($request->user()->isAdministrator() && $request->has('department_id')) {
                $teacher->department_id = $request->validated('department_id');
            }
            if ($teacher->isDirty('department_id')) {
                $teacher->classRecords()->update(['department_id' => $teacher->department_id]);
            }
            $teacher->save();
        });

        return redirect()->route('teachers.index')->with('status', 'Teacher account saved.');
    }

    public function destroy(User $teacher): RedirectResponse
    {
        $this->ensureManageable($teacher);
        if (! $teacher->deleteUnlessHasClassRecords()) {
            return redirect()->route('teachers.index')->with('error', 'This account owns class records and cannot be deleted.');
        }

        return redirect()->route('teachers.index')->with('status', 'Account deleted.');
    }

    private function ensureManageable(User $teacher): void
    {
        abort_unless($teacher->role === null || $teacher->isTeacher(), 404);
        abort_if(auth()->user()->isDepartmentAdmin() && $teacher->department_id !== auth()->user()->department_id, 404);
    }
}
