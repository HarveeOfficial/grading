<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $teacher->exists ? ($teacher->isTeacher() ? __('Edit teacher') : __('Approve teacher')) : __('Add teacher') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                @if ($teacher->exists && ! $teacher->isTeacher())
                    <p class="mb-4 text-sm text-gray-600">{{ __('Saving this account grants teacher access.') }}</p>
                @endif
                <form method="POST" action="{{ $teacher->exists ? route('teachers.update', $teacher) : route('teachers.store') }}" class="space-y-5">
                    @csrf
                    @if ($teacher->exists)
                        @method('PUT')
                    @endif
                    @if (auth()->user()->isAdministrator())
                        <x-department-select :departments="$departments" :selected="$teacher->department_id" />
                        @if ($teacher->exists)
                            <p class="text-sm text-slate-600">{{ __('Changing departments moves this teacher’s class records. Enrollments and scores are preserved, but students from other departments are hidden from department staff. Grading configuration is locked while those students remain enrolled; overall administrators and the students can still view their records.') }}</p>
                        @endif
                    @endif
                    <div>
                        <x-input-label for="name" :value="__('Name')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $teacher->name)" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="email" :value="__('Email')" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $teacher->email)" required autocomplete="email" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="password" :value="$teacher->exists ? __('New password (leave blank to keep current password)') : __('Password')" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :required="! $teacher->exists" autocomplete="new-password" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        @if ($teacher->exists)
                            <p class="mt-2 text-sm text-gray-600">{{ __('Changing the password signs out existing staff sessions.') }}</p>
                        @endif
                    </div>
                    <div>
                        <x-input-label for="password_confirmation" :value="__('Confirm password')" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" :required="! $teacher->exists" autocomplete="new-password" />
                    </div>
                    <div class="flex items-center gap-4">
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                        <a href="{{ route('teachers.index') }}" class="text-sm text-gray-600 underline">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
