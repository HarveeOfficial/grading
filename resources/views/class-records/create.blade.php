<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('Create class record') }}</h2></x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('class-records.store') }}" class="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg">
                @csrf
                @if (auth()->user()->isDepartmentAdmin())
                    <div>
                        <x-input-label for="teacher_id" :value="__('Teacher')" />
                        <select id="teacher_id" name="teacher_id" required class="mt-1 block w-full rounded-md border-gray-300">
                            <option value="">{{ __('Select a teacher') }}</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('teacher_id')" />
                    </div>
                @endif
                @foreach (['academic_year_id' => [__('Academic year'), $years], 'semester_id' => [__('Semester'), $semesters], 'subject_id' => [__('Subject'), $subjects], 'section_id' => [__('Course, year and section'), $sections]] as $field => [$label, $options])
                    <div>
                        @if ($field === 'section_id')
                            <x-section-select :sections="$sections" :label="$label" :placeholder="__('Select an option')" :selected="old($field)" :required="true" />
                        @else
                            <x-input-label :for="$field" :value="$label" />
                            <select id="{{ $field }}" name="{{ $field }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('Select an option') }}</option>
                                @foreach ($options as $option)
                                    <option value="{{ $option->id }}" @selected(old($field) == $option->id)>{{ $field === 'subject_id' ? $option->code.' - '.$option->title : $option->name }}</option>
                                @endforeach
                            </select>
                        @endif
                        <x-input-error :messages="$errors->get($field)" class="mt-2" />
                    </div>
                @endforeach
                <div class="flex items-center gap-4">
                    <x-primary-button>{{ __('Create') }}</x-primary-button>
                    <a href="{{ route('class-records.index') }}" class="text-sm text-gray-600 underline">{{ __('Cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
