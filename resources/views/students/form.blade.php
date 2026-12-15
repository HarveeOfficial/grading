<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">{{ $student->exists ? __('Edit student') : __('Add student') }}</h2>
    </x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <form method="POST" action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}" class="space-y-5">
                    @csrf
                    @if ($student->exists)
                        @method('PUT')
                    @endif
                    @if (auth()->user()->isAdministrator())
                        <x-department-select :departments="$departments" :selected="$student->department_id" />
                    @endif
                    @foreach (['student_number' => __('Student number'), 'first_name' => __('First name'), 'middle_name' => __('Middle name'), 'last_name' => __('Last name')] as $name => $label)
                        @php($oldValue = old($name, $student->{$name}))
                        <div>
                            <x-input-label :for="$name" :value="$label" />
                            <x-text-input :id="$name" :name="$name" type="text" class="mt-1 block w-full" :value="is_scalar($oldValue) ? $oldValue : ''" :required="$name !== 'middle_name'" :maxlength="$name === 'student_number' ? 50 : 100" />
                            <x-input-error :messages="$errors->get($name)" class="mt-2" />
                        </div>
                    @endforeach
                    <div>
                        <x-section-select :sections="$sections" :label="__('Current course, year and section')" :placeholder="__('Not assigned')" :selected="old('section_id', $student->section_id)" />
                        <x-input-error :messages="$errors->get('section_id')" class="mt-2" />
                    </div>
                    @if ($student->exists)
                        <div class="space-y-4 border-t border-gray-200 pt-5">
                            <div>
                                <h3 class="font-semibold text-gray-800">{{ __('Change student password') }}</h3>
                                <p class="mt-1 text-sm text-gray-600">{{ __('Leave blank to keep the current password. Existing student sessions will be signed out.') }}</p>
                                @if ($student->must_change_password)
                                    <p class="mt-1 text-sm text-gray-600">{{ __('This student will still need to choose a password on their first login.') }}</p>
                                @endif
                            </div>
                            <div>
                                <x-input-label for="password" :value="__('New password')" />
                                <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="password_confirmation" :value="__('Confirm password')" />
                                <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                            </div>
                        </div>
                    @endif
                    <div class="flex items-center gap-4">
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                        <a href="{{ route('students.index') }}" class="text-sm text-gray-600 underline">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
