<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DepartmentAdminController extends Controller
{
    public function index(): View
    {
        return view('department-admins.index', ['admins' => User::where('role', User::ROLE_DEPARTMENT_ADMIN)->with(['department', 'course'])->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return $this->form(new User);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = new User;
        $this->save($request, $admin);

        return redirect()->route('department-admins.index')->with('status', 'Department administrator created.');
    }

    public function edit(User $departmentAdmin): View
    {
        $this->ensureAdmin($departmentAdmin);

        return $this->form($departmentAdmin);
    }

    public function update(Request $request, User $departmentAdmin): RedirectResponse
    {
        $this->ensureAdmin($departmentAdmin);
        $this->save($request, $departmentAdmin);

        return redirect()->route('department-admins.index')->with('status', 'Department administrator updated.');
    }

    public function destroy(User $departmentAdmin): RedirectResponse
    {
        $this->ensureAdmin($departmentAdmin);
        $departmentAdmin->delete();

        return redirect()->route('department-admins.index')->with('status', 'Department administrator deleted.');
    }

    private function ensureAdmin(User $user): void
    {
        abort_unless($user->role === User::ROLE_DEPARTMENT_ADMIN, 404);
    }

    private function form(User $admin): View
    {
        return view('department-admins.form', [
            'admin' => $admin,
            'departments' => Department::orderBy('name')->get(),
            'courses' => Course::orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, User $admin): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($admin)],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')],
            'password' => [$admin->exists ? 'nullable' : 'required', 'string', 'confirmed', 'max:72', Password::defaults()],
        ]);
        $admin->fill(collect($data)->only(['name', 'email'])->all());
        if ($admin->isDirty('email')) {
            $admin->email_verified_at = null;
        }
        if (! empty($data['password'])) {
            $admin->password = $data['password'];
        }
        $admin->role = User::ROLE_DEPARTMENT_ADMIN;
        $admin->department_id = $data['department_id'];
        $admin->course_id = $data['course_id'];
        $admin->save();
    }
}
