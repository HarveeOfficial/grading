<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAcademicCatalogRequest;
use App\Models\AcademicYear;
use App\Models\ClassRecord;
use App\Models\Course;
use App\Models\Department;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\YearLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AcademicCatalogController extends Controller
{
    private const CATALOGS = [
        'academic-years' => [
            'label' => 'Academic Years', 'model' => AcademicYear::class, 'search' => ['name'], 'unique' => 'name',
            'fields' => [
                'name' => ['label' => 'Name', 'type' => 'text'],
                'starts_on' => ['label' => 'Start date', 'type' => 'date'],
                'ends_on' => ['label' => 'End date', 'type' => 'date'],
            ],
        ],
        'semesters' => [
            'label' => 'Semesters', 'model' => Semester::class, 'search' => ['name'], 'unique' => 'name',
            'fields' => ['name' => ['label' => 'Name', 'type' => 'text']],
        ],
        'courses' => [
            'label' => 'Courses', 'model' => Course::class, 'search' => ['code', 'name'], 'unique' => 'code',
            'fields' => [
                'code' => ['label' => 'Code', 'type' => 'text'],
                'name' => ['label' => 'Name', 'type' => 'text'],
            ],
        ],
        'year-levels' => [
            'label' => 'Year Levels', 'model' => YearLevel::class, 'search' => ['name'], 'unique' => 'name',
            'fields' => ['name' => ['label' => 'Name', 'type' => 'text']],
        ],
        'sections' => [
            'label' => 'Sections', 'model' => Section::class, 'search' => ['name'], 'unique' => 'name',
            'fields' => [
                'name' => ['label' => 'Name', 'type' => 'text'],
                'course_id' => ['label' => 'Course', 'type' => 'select', 'relation' => 'course'],
                'year_level_id' => ['label' => 'Year level', 'type' => 'select', 'relation' => 'yearLevel'],
            ],
        ],
        'subjects' => [
            'label' => 'Subjects', 'model' => Subject::class, 'search' => ['code', 'title'], 'unique' => 'code',
            'fields' => [
                'code' => ['label' => 'Code', 'type' => 'text'],
                'title' => ['label' => 'Title', 'type' => 'text'],
                'units' => ['label' => 'Units', 'type' => 'number'],
            ],
        ],
    ];

    public function index(Request $request, string $catalog): View
    {
        $this->authorizeCatalog($catalog);
        $definition = self::CATALOGS[$catalog];
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $model = $definition['model'];
        $query = $model::query();

        if ($catalog === 'sections') {
            $query->with(['course', 'yearLevel']);
            if ($request->user()->isDepartmentAdmin()) {
                $query->where('department_id', $request->user()->department_id);
            }
        }
        if ($catalog === 'subjects' && $request->user()->isDepartmentAdmin()) {
            $query->where('department_id', $request->user()->department_id);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($definition, $search): void {
                foreach ($definition['search'] as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        $records = $query->orderBy($definition['search'][0])->orderBy('id')->paginate(20)->withQueryString();
        $showCurrentPeriod = $request->user()->isAdministrator() && in_array($catalog, ['academic-years', 'semesters'], true);

        return view('academics.index', [
            'catalog' => $catalog,
            'definition' => $definition,
            'catalogs' => $request->user()->isDepartmentAdmin()
                ? array_intersect_key(self::CATALOGS, array_flip(['sections', 'subjects']))
                : self::CATALOGS,
            'records' => $records,
            'currentPeriod' => $showCurrentPeriod
                ? DB::table('current_academic_period')->where('id', 1)->first()
                : null,
            'periodYears' => $showCurrentPeriod
                ? AcademicYear::orderBy('name')->get()
                : collect(),
            'periodSemesters' => $showCurrentPeriod
                ? Semester::orderBy('name')->get()
                : collect(),
        ]);
    }

    public function updateCurrentPeriod(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ]);

        DB::table('current_academic_period')->upsert([['id' => 1, ...$data]], ['id'], ['academic_year_id', 'semester_id']);

        return redirect()->route('academics.index', 'academic-years')->with('status', 'Current academic period updated.');
    }

    public function create(string $catalog): View
    {
        $this->authorizeCatalog($catalog);
        $definition = self::CATALOGS[$catalog];
        $model = $definition['model'];

        return $this->form($catalog, new $model);
    }

    public function store(SaveAcademicCatalogRequest $request, string $catalog): RedirectResponse
    {
        $definition = self::CATALOGS[$catalog];
        $model = $definition['model'];
        $record = new $model;
        if (in_array($catalog, ['sections', 'subjects'], true) && $request->user()->isDepartmentAdmin()) {
            $record->department_id = $request->user()->department_id;
        }
        $data = $request->validated();
        if (in_array($catalog, ['sections', 'subjects'], true) && $request->user()->isDepartmentAdmin()) {
            unset($data['department_id']);
        }
        $this->save($record, $data, $definition['unique']);

        return redirect()->route('academics.index', $catalog)->with('status', 'Record created.');
    }

    public function edit(string $catalog, int $record): View
    {
        return $this->form($catalog, $this->find($catalog, $record));
    }

    public function update(SaveAcademicCatalogRequest $request, string $catalog, int $record): RedirectResponse
    {
        $data = $request->validated();
        if ($catalog === 'sections' && $request->user()->isDepartmentAdmin()) {
            unset($data['department_id']);
        }
        $model = $this->find($catalog, $record);
        if ($catalog === 'sections' && array_key_exists('department_id', $data)
            && (string) $model->department_id !== (string) $data['department_id']
            && ($model->students()->withTrashed()->exists() || ClassRecord::where('section_id', $model->id)->exists())) {
            throw ValidationException::withMessages(['department_id' => 'A section with students or class records cannot be transferred.']);
        }
        $this->save($model, $data, self::CATALOGS[$catalog]['unique']);

        return redirect()->route('academics.index', $catalog)->with('status', 'Record updated.');
    }

    public function destroy(string $catalog, int $record): RedirectResponse
    {
        try {
            $this->find($catalog, $record)->delete();
        } catch (QueryException $exception) {
            $driverCode = $exception->errorInfo[1] ?? null;
            $isForeignKey = $driverCode === 1451
                || ($driverCode === 19 && str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed'));

            if (! $isForeignKey) {
                throw $exception;
            }

            return redirect()->route('academics.index', $catalog)
                ->with('error', 'This record is in use and cannot be deleted.');
        }

        return redirect()->route('academics.index', $catalog)->with('status', 'Record deleted.');
    }

    private function find(string $catalog, int $id): Model
    {
        $this->authorizeCatalog($catalog);
        abort_if($catalog === 'subjects' && auth()->user()->isDepartmentAdmin(), 403);
        $model = self::CATALOGS[$catalog]['model'];

        $query = $model::query();
        if ($catalog === 'sections' && auth()->user()->isDepartmentAdmin()) {
            $query->where('department_id', auth()->user()->department_id);
        }

        return $query->findOrFail($id);
    }

    private function form(string $catalog, Model $record): View
    {
        $options = $catalog === 'sections' ? [
            'course_id' => Course::orderBy('name')->pluck('name', 'id'),
            'year_level_id' => YearLevel::orderBy('name')->pluck('name', 'id'),
        ] : [];

        $definition = self::CATALOGS[$catalog];
        if (in_array($catalog, ['sections', 'subjects'], true) && auth()->user()->isAdministrator()) {
            $definition['fields']['department_id'] = ['label' => 'Department', 'type' => 'select'];
            $options['department_id'] = Department::orderBy('name')->pluck('name', 'id');
        }

        return view('academics.form', [
            'catalog' => $catalog,
            'definition' => $definition,
            'record' => $record,
            'options' => $options,
            'sectionCourse' => $catalog === 'sections' && auth()->user()->isDepartmentAdmin()
                ? ($record->exists ? $record->course : auth()->user()->course)
                : null,
        ]);
    }

    private function authorizeCatalog(string $catalog): void
    {
        abort_unless(auth()->user()->isAdministrator() || (auth()->user()->isDepartmentAdmin() && in_array($catalog, ['sections', 'subjects'], true)), 403);
    }

    private function save(Model $record, array $data, string $uniqueField): void
    {
        try {
            $record->fill($data)->save();
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([$uniqueField => 'This value is already in use.']);
        }
    }
}
