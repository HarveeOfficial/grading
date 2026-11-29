<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAcademicCatalogRequest;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\YearLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $definition = self::CATALOGS[$catalog];
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $model = $definition['model'];
        $query = $model::query();

        if ($catalog === 'sections') {
            $query->with(['course', 'yearLevel']);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($definition, $search): void {
                foreach ($definition['search'] as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        $records = $query->orderBy($definition['search'][0])->orderBy('id')->paginate(20)->withQueryString();

        return view('academics.index', [
            'catalog' => $catalog,
            'definition' => $definition,
            'catalogs' => self::CATALOGS,
            'records' => $records,
        ]);
    }

    public function create(string $catalog): View
    {
        $definition = self::CATALOGS[$catalog];
        $model = $definition['model'];

        return $this->form($catalog, new $model);
    }

    public function store(SaveAcademicCatalogRequest $request, string $catalog): RedirectResponse
    {
        $definition = self::CATALOGS[$catalog];
        $model = $definition['model'];
        $record = new $model;
        $this->save($record, $request->validated(), $definition['unique']);

        return redirect()->route('academics.index', $catalog)->with('status', 'Record created.');
    }

    public function edit(string $catalog, int $record): View
    {
        return $this->form($catalog, $this->find($catalog, $record));
    }

    public function update(SaveAcademicCatalogRequest $request, string $catalog, int $record): RedirectResponse
    {
        $this->save($this->find($catalog, $record), $request->validated(), self::CATALOGS[$catalog]['unique']);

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
        $model = self::CATALOGS[$catalog]['model'];

        return $model::query()->findOrFail($id);
    }

    private function form(string $catalog, Model $record): View
    {
        $options = $catalog === 'sections' ? [
            'course_id' => Course::orderBy('name')->pluck('name', 'id'),
            'year_level_id' => YearLevel::orderBy('name')->pluck('name', 'id'),
        ] : [];

        return view('academics.form', [
            'catalog' => $catalog,
            'definition' => self::CATALOGS[$catalog],
            'record' => $record,
            'options' => $options,
        ]);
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
