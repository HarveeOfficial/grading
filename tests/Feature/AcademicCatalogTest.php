<?php

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Department;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use App\Models\YearLevel;
use Illuminate\Support\Facades\DB;

test('only overall administrators can set the current academic period', function () {
    $admin = User::factory()->administrator()->create();
    $year = AcademicYear::factory()->create(['name' => 'School Year 2026-2027']);
    $semester = Semester::factory()->create(['name' => 'First Semester']);
    $period = ['academic_year_id' => $year->id, 'semester_id' => $semester->id];

    $this->actingAs($admin)->get(route('academics.index', 'academic-years'))
        ->assertOk()->assertSee('Set current period');
    $this->actingAs($admin)->put(route('academics.current-period.update'), $period)
        ->assertRedirect(route('academics.index', 'academic-years'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('current_academic_period', ['id' => 1, ...$period]);
    $this->actingAs(User::factory()->teacher()->create())->get(route('dashboard'))
        ->assertOk()->assertSee('Current academic period')->assertSee($year->name)->assertSee($semester->name);

    foreach ([User::factory()->teacher()->create(), User::factory()->departmentAdmin()->create()] as $user) {
        $this->actingAs($user)->put(route('academics.current-period.update'), $period)->assertForbidden();
    }

    $this->actingAs($admin)->from(route('academics.index', 'academic-years'))
        ->put(route('academics.current-period.update'), ['academic_year_id' => 999999, 'semester_id' => ''])
        ->assertSessionHasErrors(['academic_year_id', 'semester_id']);
    $this->assertDatabaseHas('current_academic_period', ['id' => 1, ...$period]);
    $this->actingAs($admin)->delete(route('academics.destroy', ['academic-years', $year->id]))->assertSessionHas('error');
    $this->actingAs($admin)->delete(route('academics.destroy', ['semesters', $semester->id]))->assertSessionHas('error');
});

test('only administrators can access academic management', function (?string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('academics.index', 'courses'))->assertForbidden();
    $this->actingAs($user)->post(route('academics.store', 'courses'), [
        'code' => 'CS', 'name' => 'Computer Science',
    ])->assertForbidden();

    $this->assertDatabaseMissing('courses', ['code' => 'CS']);
})->with([
    'teacher' => [User::ROLE_TEACHER],
    'unapproved' => [null],
]);

test('guests are redirected and unknown catalogs are not found', function () {
    $this->get(route('academics.index', 'courses'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->administrator()->create())
        ->get('/academic/users')->assertNotFound();
});

test('administrators can create, view, update, and delete catalog records', function (
    string $catalog,
    string $table,
    array $attributes,
    string $changedField,
    string $changedValue
) {
    $admin = User::factory()->administrator()->create();
    if ($catalog === 'subjects') {
        $attributes['department_id'] = Department::factory()->create()->id;
    }

    $this->actingAs($admin)->get(route('academics.index', $catalog))->assertOk();
    $this->actingAs($admin)->get(route('academics.create', $catalog))->assertOk();
    $this->actingAs($admin)->post(route('academics.store', $catalog), $attributes)
        ->assertSessionHasNoErrors()->assertRedirect(route('academics.index', $catalog));
    $this->assertDatabaseHas($table, $attributes);

    $id = DB::table($table)->value('id');
    $this->actingAs($admin)->get(route('academics.edit', [$catalog, $id]))->assertOk();
    $this->actingAs($admin)->put(route('academics.update', [$catalog, $id]), [
        ...$attributes,
        $changedField => $changedValue,
    ])->assertSessionHasNoErrors()->assertRedirect(route('academics.index', $catalog));
    $this->assertDatabaseHas($table, ['id' => $id, $changedField => $changedValue]);

    $this->actingAs($admin)->delete(route('academics.destroy', [$catalog, $id]))
        ->assertRedirect(route('academics.index', $catalog));
    $this->assertDatabaseMissing($table, ['id' => $id]);
})->with([
    'academic year' => ['academic-years', 'academic_years', ['name' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31'], 'name', '2027-2028'],
    'semester' => ['semesters', 'semesters', ['name' => 'First Semester'], 'name', 'Second Semester'],
    'course' => ['courses', 'courses', ['code' => 'BSIT', 'name' => 'Information Technology'], 'name', 'Computing'],
    'year level' => ['year-levels', 'year_levels', ['name' => 'First Year'], 'name', 'Second Year'],
    'subject' => ['subjects', 'subjects', ['code' => 'IT101', 'title' => 'Computing', 'units' => '3.00'], 'title', 'Programming'],
]);

test('academic year dates and subject units are validated without rounding', function () {
    $admin = User::factory()->administrator()->create();

    $this->actingAs($admin)->post(route('academics.store', 'academic-years'), [
        'name' => 'Invalid year', 'starts_on' => '2027-01-01', 'ends_on' => '2026-01-01',
    ])->assertSessionHasErrors('ends_on');
    $this->actingAs($admin)->post(route('academics.store', 'subjects'), [
        'code' => 'IT101', 'title' => 'Computing', 'units' => '3.125', 'department_id' => Department::factory()->create()->id,
    ])->assertSessionHasErrors('units');
    $this->assertDatabaseCount('academic_years', 0);
    $this->assertDatabaseCount('subjects', 0);
});

test('catalog unique fields reject duplicates', function () {
    $admin = User::factory()->administrator()->create();
    Course::factory()->create(['code' => 'BSIT']);

    $this->actingAs($admin)->post(route('academics.store', 'courses'), [
        'code' => 'BSIT', 'name' => 'Duplicate',
    ])->assertSessionHasErrors('code');

    $this->assertDatabaseCount('courses', 1);
});

test('sections are unique per course and year level and protect their parents from deletion', function () {
    $admin = User::factory()->administrator()->create();
    $course = Course::factory()->create();
    $yearLevel = YearLevel::factory()->create();
    $anotherYear = YearLevel::factory()->create();
    $attributes = ['name' => 'A', 'course_id' => $course->id, 'year_level_id' => $yearLevel->id];

    $this->actingAs($admin)->post(route('academics.store', 'sections'), $attributes)
        ->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('academics.store', 'sections'), $attributes)
        ->assertSessionHasErrors('name');
    $this->actingAs($admin)->post(route('academics.store', 'sections'), [
        ...$attributes, 'year_level_id' => $anotherYear->id,
    ])->assertSessionHasNoErrors();

    $section = Section::where($attributes)->firstOrFail();
    $this->actingAs($admin)->get(route('academics.index', 'sections'))
        ->assertOk()->assertSee($course->name)->assertSee($yearLevel->name);
    $this->actingAs($admin)->get(route('academics.edit', ['sections', $section->id]))->assertOk();
    $this->actingAs($admin)->put(route('academics.update', ['sections', $section->id]), $attributes)
        ->assertSessionHasNoErrors();
    $this->actingAs($admin)->delete(route('academics.destroy', ['courses', $course->id]))
        ->assertSessionHas('error');
    $this->actingAs($admin)->delete(route('academics.destroy', ['year-levels', $yearLevel->id]))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('courses', ['id' => $course->id]);
    $this->assertDatabaseHas('year_levels', ['id' => $yearLevel->id]);
    $this->assertDatabaseCount('sections', 2);

    $this->actingAs($admin)->delete(route('academics.destroy', ['sections', $section->id]))
        ->assertRedirect(route('academics.index', 'sections'));
    $this->assertDatabaseMissing('sections', ['id' => $section->id]);
});

test('section inputs must identify valid parent records', function () {
    $admin = User::factory()->administrator()->create();

    $this->actingAs($admin)->from(route('academics.create', 'sections'))->post(route('academics.store', 'sections'), [
        'name' => 'A', 'course_id' => ['invalid'], 'year_level_id' => 999,
    ])->assertSessionHasErrors(['course_id', 'year_level_id']);
    $this->actingAs($admin)->get(route('academics.create', 'sections'))->assertOk();

    $this->assertDatabaseCount('sections', 0);
});

test('search filters records and rendered content is escaped', function () {
    $admin = User::factory()->administrator()->create();
    Course::factory()->create(['code' => 'FIND', 'name' => '<script>alert(1)</script>']);
    Course::factory()->create(['code' => 'OTHER', 'name' => 'Other Course']);

    $this->actingAs($admin)->get(route('academics.index', ['courses', 'search' => 'FIND']))
        ->assertOk()->assertSee('FIND')->assertDontSee('Other Course')
        ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
});
