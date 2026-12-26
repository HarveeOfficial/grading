<?php

use App\Http\Controllers\AcademicCatalogController;
use App\Http\Controllers\AssessmentActivityController;
use App\Http\Controllers\ClassRecordController;
use App\Http\Controllers\DepartmentAdminController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\GradingComponentController;
use App\Http\Controllers\GradingTemplateController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\StudentScoreController;
use App\Http\Controllers\TeacherController;
use App\Http\Middleware\EnsureStudentSession;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('student')->name('student.')->group(function () {
    Route::redirect('login', '/login')->name('login');

    Route::middleware(EnsureStudentSession::class)->group(function () {
        Route::get('password', [StudentPortalController::class, 'password'])->name('password');
        Route::post('password', [StudentPortalController::class, 'updatePassword'])->name('password.update');
        Route::post('logout', [StudentPortalController::class, 'logout'])->name('logout');
        Route::get('scores', [StudentPortalController::class, 'scores'])
            ->middleware(EnsureStudentSession::class.':password')->name('scores');
    });
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'auth.session', 'verified'])->name('dashboard');

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('class-records', [ClassRecordController::class, 'index'])->name('class-records.index');
    Route::post('class-records/export', [StudentScoreController::class, 'exportSelectedRecords'])->name('scores.export.selected');
    Route::get('class-records/create', [ClassRecordController::class, 'create'])->name('class-records.create');
    Route::post('class-records', [ClassRecordController::class, 'store'])->name('class-records.store');
    Route::get('class-records/{classRecord}', [ClassRecordController::class, 'show'])->name('class-records.show');
    Route::post('class-records/{classRecord}/students', [ClassRecordController::class, 'enroll'])->name('class-records.students.store');
    Route::post('class-records/{classRecord}/students/section', [ClassRecordController::class, 'enrollSection'])->name('class-records.students.section');
    Route::delete('class-records/{classRecord}/students/{student}', [ClassRecordController::class, 'removeStudent'])->withTrashed()->name('class-records.students.destroy');
    Route::get('class-records/{classRecord}/scores', [StudentScoreController::class, 'redirectLegacyEntry'])->middleware('can:view,classRecord')->name('scores.index');
    Route::get('class-records/{classRecord}/scores/excel', [StudentScoreController::class, 'excel'])->middleware('can:view,classRecord')->name('scores.excel');
    Route::get('class-records/{classRecord}/scores/summary', [StudentScoreController::class, 'summary'])->middleware('can:view,classRecord')->name('scores.summary');
    Route::get('class-records/{classRecord}/scores/summary/export/pdf', [StudentScoreController::class, 'exportSummaryPdf'])->middleware('can:view,classRecord')->name('scores.summary.pdf');
    Route::get('class-records/{classRecord}/scores/export', [StudentScoreController::class, 'exportRecord'])->middleware('can:view,classRecord')->name('scores.export');
    Route::get('class-records/{classRecord}/score-history', [StudentScoreController::class, 'history'])->middleware('can:view,classRecord')->name('scores.history');
    Route::post('class-records/{classRecord}/scores/{student}/{assessmentActivity}', [StudentScoreController::class, 'store'])
        ->withTrashed()->middleware('can:update,classRecord')->name('scores.store');
    Route::post('class-records/{classRecord}/scores/periods/{gradingPeriod}/components/{gradingComponent}/activities', [AssessmentActivityController::class, 'store'])
        ->scopeBindings()->middleware('can:updateGrading,classRecord')->name('scores.activities.store');

    Route::prefix('class-records/{classRecord}/grading')->name('grading.')->scopeBindings()->group(function () {
        Route::get('/', [GradingTemplateController::class, 'show'])->middleware('can:view,classRecord')->name('show');
        Route::post('/', [GradingTemplateController::class, 'store'])->middleware('can:updateGrading,classRecord')->name('store');
        Route::put('/', [GradingTemplateController::class, 'update'])->middleware('can:updateGrading,classRecord')->name('update');

        Route::middleware('can:updateGrading,classRecord')->group(function () {
            Route::get('periods/{gradingPeriod}/components/create', [GradingComponentController::class, 'create'])->name('components.create');
            Route::post('periods/{gradingPeriod}/components', [GradingComponentController::class, 'store'])->name('components.store');
            Route::get('periods/{gradingPeriod}/components/{gradingComponent}/edit', [GradingComponentController::class, 'edit'])->name('components.edit');
            Route::put('periods/{gradingPeriod}/components/{gradingComponent}', [GradingComponentController::class, 'update'])->name('components.update');
            Route::delete('periods/{gradingPeriod}/components/{gradingComponent}', [GradingComponentController::class, 'destroy'])->name('components.destroy');

            Route::get('periods/{gradingPeriod}/components/{gradingComponent}/activities/{assessmentActivity}/edit', [AssessmentActivityController::class, 'edit'])->name('activities.edit');
            Route::put('periods/{gradingPeriod}/components/{gradingComponent}/activities/{assessmentActivity}', [AssessmentActivityController::class, 'update'])->name('activities.update');
            Route::delete('periods/{gradingPeriod}/components/{gradingComponent}/activities/{assessmentActivity}', [AssessmentActivityController::class, 'destroy'])->name('activities.destroy');
        });
    });

    Route::resource('teachers', TeacherController::class)
        ->except('show')
        ->middleware('can:manage-teachers');

    Route::middleware('can:manage-departments')->group(function () {
        Route::resource('departments', DepartmentController::class)->except('show');
        Route::resource('department-admins', DepartmentAdminController::class)->except('show');
    });

    Route::middleware('can:manage-students')->group(function () {
        Route::get('students/import', [StudentController::class, 'importForm'])->name('students.import');
        Route::post('students/import', [StudentController::class, 'import'])->name('students.import.store');
        Route::patch('students/{student}/restore', [StudentController::class, 'restore'])
            ->withTrashed()->name('students.restore');
        Route::resource('students', StudentController::class)->except('show');
    });

    Route::put('academic/current-period', [AcademicCatalogController::class, 'updateCurrentPeriod'])
        ->middleware('can:manage-departments')->name('academics.current-period.update');

    Route::prefix('academic/{catalog}')
        ->name('academics.')
        ->middleware('can:manage-academics')
        ->where(['catalog' => 'academic-years|semesters|courses|year-levels|sections|subjects', 'record' => '[0-9]+'])
        ->group(function () {
            Route::get('/', [AcademicCatalogController::class, 'index'])->name('index');
            Route::get('/create', [AcademicCatalogController::class, 'create'])->name('create');
            Route::post('/', [AcademicCatalogController::class, 'store'])->name('store');
            Route::get('/{record}/edit', [AcademicCatalogController::class, 'edit'])->name('edit');
            Route::put('/{record}', [AcademicCatalogController::class, 'update'])->name('update');
            Route::delete('/{record}', [AcademicCatalogController::class, 'destroy'])->name('destroy');
        });
});

require __DIR__.'/auth.php';
