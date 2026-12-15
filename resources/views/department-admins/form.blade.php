<x-app-layout>
    <x-slot name="header" class="w-full">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-900">{{ $admin->exists ? __('Edit department administrator') : __('Add department administrator') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Manage account details and department access.') }}</p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('Account details') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __('Choose the department this administrator will manage.') }}</p>
                <form method="POST" action="{{ $admin->exists ? route('department-admins.update', $admin) : route('department-admins.store') }}" class="mt-6 space-y-5">
                    @csrf
                    @if ($admin->exists)
                        @method('PUT')
                    @endif
                    @foreach (['name' => __('Name'), 'email' => __('Email')] as $field => $label)
                        <div>
                            <x-input-label :for="$field" :value="$label" />
                            <x-text-input :id="$field" :name="$field" class="mt-1 block w-full" :value="old($field, $admin->{$field})" required />
                            <x-input-error :messages="$errors->get($field)" class="mt-2" />
                        </div>
                    @endforeach
                    <x-department-select :departments="$departments" :selected="$admin->department_id" />
                    <div>
                        <x-input-label for="course_id" :value="__('Course')" />
                        <select id="course_id" name="course_id" required class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Select a course') }}</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected((string) old('course_id', $admin->course_id) === (string) $course->id)>{{ $course->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('course_id')" class="mt-2" />
                    </div>
                    <div class="space-y-5 border-t border-slate-100 pt-5">
                        <div>
                            <x-input-label for="password" :value="$admin->exists ? __('New password') : __('Password')" />
                            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :required="! $admin->exists" autocomplete="new-password" />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            @if ($admin->exists)
                                <p class="mt-2 text-sm text-slate-500">{{ __('Leave blank to keep the current password.') }}</p>
                            @endif
                        </div>
                        <div>
                            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
                            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-5">
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                        <a href="{{ route('department-admins.index') }}" class="text-sm font-medium text-slate-600 underline hover:text-slate-900">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
