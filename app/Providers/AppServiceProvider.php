<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-teachers', fn (User $user): bool => $user->isAdministrator() || $user->isDepartmentAdmin());
        Gate::define('manage-academics', fn (User $user): bool => $user->isAdministrator() || $user->isDepartmentAdmin());
        Gate::define('manage-students', fn (User $user): bool => $user->isAdministrator() || $user->isDepartmentAdmin());
        Gate::define('manage-departments', fn (User $user): bool => $user->isAdministrator());

        View::composer('layouts.navigation', function (ViewInstance $view): void {
            $period = DB::table('current_academic_period')
                ->leftJoin('academic_years', 'academic_years.id', '=', 'current_academic_period.academic_year_id')
                ->leftJoin('semesters', 'semesters.id', '=', 'current_academic_period.semester_id')
                ->where('current_academic_period.id', 1)
                ->select('academic_years.name as year_name', 'semesters.name as semester_name')
                ->first();

            $view->with('currentAcademicPeriod', $period);
        });
    }
}
