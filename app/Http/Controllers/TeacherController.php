<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTeacherRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $teachers = User::query()
            ->where(fn ($query) => $query->where('role', User::ROLE_TEACHER)->orWhereNull('role'))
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
        return view('teachers.form', ['teacher' => new User]);
    }

    public function store(SaveTeacherRequest $request): RedirectResponse
    {
        $teacher = new User;
        $teacher->fill($request->safe()->only(['name', 'email', 'password']));
        $teacher->role = User::ROLE_TEACHER;
        $teacher->save();

        return redirect()->route('teachers.index')->with('status', 'Teacher account created.');
    }

    public function edit(User $teacher): View
    {
        $this->ensureManageable($teacher);

        return view('teachers.form', compact('teacher'));
    }

    public function update(SaveTeacherRequest $request, User $teacher): RedirectResponse
    {
        $this->ensureManageable($teacher);
        $teacher->fill($request->safe()->only(['name', 'email']));

        if ($teacher->isDirty('email')) {
            $teacher->email_verified_at = null;
        }

        if ($request->filled('password')) {
            $teacher->password = $request->validated('password');
        }

        $teacher->role = User::ROLE_TEACHER;
        $teacher->save();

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
    }
}
