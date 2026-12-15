<x-app-layout>
    <x-slot name="header" class="w-full">
        <h2 class="text-xl font-semibold leading-tight text-slate-900">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="w-full space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('Workspace access') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __('Your current role and department.') }}</p>
                <dl class="mt-5 grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-slate-500">{{ __('Role') }}</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ auth()->user()->isAdministrator() ? __('Administrator') : (auth()->user()->isDepartmentAdmin() ? __('Department administrator') : (auth()->user()->isTeacher() ? __('Teacher') : __('Pending'))) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-slate-500">{{ __('Department') }}</dt>
                        <dd class="mt-1 break-words font-semibold text-slate-900">{{ auth()->user()->department?->name ?? __('Not assigned') }}</dd>
                    </div>
                </dl>
            </section>
            <div class="grid items-start gap-6 lg:grid-cols-2">
                <div class="flex p-4 sm:p-8 bg-white shadow sm:rounded-lg justify-center align-center">
                    <div class="w-full max-w-xl">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <div class="flex p-4 sm:p-8 bg-white shadow sm:rounded-lg justify-center align-center">
                    <div class="w-full max-w-xl">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
