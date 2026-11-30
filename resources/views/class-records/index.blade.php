<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold text-gray-800">{{ __('Class records') }}</h2>
            @can('create', App\Models\ClassRecord::class)
                <a href="{{ route('class-records.create') }}" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">{{ __('Create class record') }}</a>
            @endcan
        </div>
    </x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <form method="GET" action="{{ route('class-records.index') }}" class="mb-5 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="search" :value="__('Search subject code or title')" />
                        <x-text-input id="search" name="search" type="search" class="mt-1 block w-full" :value="$filters['search'] ?? ''" maxlength="100" />
                        <x-input-error :messages="$errors->get('search')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="subject_id" :value="__('Subject taught')" />
                        <select id="subject_id" name="subject_id" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('All subjects') }}</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected(($filters['subject_id'] ?? null) == $subject->id)>{{ $subject->code }} - {{ $subject->title }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('subject_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-section-select :sections="$sections" :label="__('Course, year and section')" :placeholder="__('All sections')" :selected="$filters['section_id'] ?? null" />
                        <x-input-error :messages="$errors->get('section_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="academic_year_id" :value="__('Academic year')" />
                        <select id="academic_year_id" name="academic_year_id" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('All academic years') }}</option>
                            @foreach ($years as $year)
                                <option value="{{ $year->id }}" @selected(($filters['academic_year_id'] ?? null) == $year->id)>{{ $year->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('academic_year_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="semester_id" :value="__('Semester')" />
                        <select id="semester_id" name="semester_id" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('All semesters') }}</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->id }}" @selected(($filters['semester_id'] ?? null) == $semester->id)>{{ $semester->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('semester_id')" class="mt-2" />
                    </div>
                    <x-primary-button>{{ __('Search') }}</x-primary-button>
                    <a href="{{ route('class-records.index') }}" class="text-sm text-gray-600 underline">{{ __('Clear') }}</a>
                </form>
                <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b text-gray-600"><tr>
                        <th class="px-3 py-3">{{ __('Subject') }}</th>
                        <th class="px-3 py-3">{{ __('Course, year and section') }}</th>
                        <th class="px-3 py-3">{{ __('Academic year / semester') }}</th>
                        <th class="px-3 py-3">{{ __('Teacher') }}</th>
                        <th class="px-3 py-3">{{ __('Students') }}</th>
                        <th class="px-3 py-3">{{ __('Action') }}</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr class="border-b">
                                <td class="px-3 py-3">{{ $record->subject->code }} - {{ $record->subject->title }}</td>
                                <td class="px-3 py-3">{{ $record->section->label() }}</td>
                                <td class="px-3 py-3">{{ $record->academicYear->name }} / {{ $record->semester->name }}</td>
                                <td class="px-3 py-3">{{ $record->teacher->name }}</td>
                                <td class="px-3 py-3">{{ $record->students_count }}</td>
                                <td class="px-3 py-3"><a class="text-indigo-700 underline" href="{{ route('class-records.show', $record) }}">{{ __('View') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-gray-500">{{ __('No class records found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
                <div class="mt-5">{{ $records->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
