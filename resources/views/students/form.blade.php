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
                    @foreach (['student_number' => __('Student number'), 'first_name' => __('First name'), 'middle_name' => __('Middle name'), 'last_name' => __('Last name')] as $name => $label)
                        @php($oldValue = old($name, $student->{$name}))
                        <div>
                            <x-input-label :for="$name" :value="$label" />
                            <x-text-input :id="$name" :name="$name" type="text" class="mt-1 block w-full" :value="is_scalar($oldValue) ? $oldValue : ''" :required="$name !== 'middle_name'" :maxlength="$name === 'student_number' ? 50 : 100" />
                            <x-input-error :messages="$errors->get($name)" class="mt-2" />
                        </div>
                    @endforeach
                    <div>
                        <x-input-label for="section_id" :value="__('Current course, year and section')" />
                        <select id="section_id" name="section_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Not assigned') }}</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected(old('section_id', $student->section_id) == $section->id)>{{ $section->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('section_id')" class="mt-2" />
                    </div>
                    <div class="flex items-center gap-4">
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                        <a href="{{ route('students.index') }}" class="text-sm text-gray-600 underline">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
