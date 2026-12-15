<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
    }
}
