<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        return view('departments.index', ['departments' => Department::orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('departments.form', ['department' => new Department]);
    }

    public function store(Request $request): RedirectResponse
    {
        Department::create($request->validate(['name' => ['required', 'string', 'max:255', 'unique:departments,name']]));

        return redirect()->route('departments.index')->with('status', 'Department created.');
    }

    public function edit(Department $department): View
    {
        return view('departments.form', compact('department'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $department->update($request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('departments')->ignore($department)]]));

        return redirect()->route('departments.index')->with('status', 'Department updated.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        try {
            $department->delete();
        } catch (QueryException $exception) {
            if (! in_array($exception->errorInfo[1] ?? null, [19, 1451], true)) {
                throw $exception;
            }

            return back()->with('error', 'This department is in use and cannot be deleted.');
        }

        return redirect()->route('departments.index')->with('status', 'Department deleted.');
    }
}
