<?php

use App\Http\Controllers\AcademicCatalogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('teachers', TeacherController::class)
        ->except('show')
        ->middleware('can:manage-teachers');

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
