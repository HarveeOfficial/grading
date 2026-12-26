<x-app-layout>
    <x-slot name="header" class="w-full">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">{{ __('Gradebook') }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('Class records') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('Organize your classes and open a record to enter or review grades.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($exportRecords->isNotEmpty())
                    <button type="button" x-on:click="$dispatch('open-modal', 'export-class-records')" class="inline-flex items-center gap-2 rounded-xl border border-indigo-600 bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        {{ __('Export class records (XLSX)') }}
                    </button>
                @endif
                @can('create', App\Models\ClassRecord::class)
                    <a href="{{ route('class-records.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" /></svg>
                        {{ __('Create class record') }}
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>
    <div class="py-8 sm:py-10">
        <div class="w-full px-4 sm:px-6 lg:px-8">
            @if ($periodNotConfigured)
                <p role="status" class="mb-4 rounded-lg bg-amber-50 p-4 text-sm text-amber-800">{{ __('The current academic period has not been set by an administrator. Select academic period filters to view records.') }}</p>
            @endif
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <form method="GET" action="{{ route('class-records.index') }}" class="flex flex-wrap items-end gap-4 border-b border-slate-100 bg-slate-50/70 p-5 sm:p-6">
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
                    <a href="{{ route('class-records.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-500 transition hover:bg-white hover:text-slate-800">{{ __('Clear filters') }}</a>
                </form>
                <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-500"><tr>
                        <th class="px-3 py-3">{{ __('Subject') }}</th>
                        <th class="px-3 py-3">{{ __('Course, year and section') }}</th>
                        <th class="px-3 py-3">{{ __('Academic year / semester') }}</th>
                        {{-- <th class="px-3 py-3">{{ __('Teacher') }}</th> --}}
                        <th class="px-3 py-3">{{ __('Students') }}</th>
                        <th class="px-3 py-3">{{ __('Action') }}</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr class="border-b border-slate-100 transition hover:bg-indigo-50/40">
                                <td class="px-4 py-4">
                                    <span class="block font-semibold text-slate-800">{{ $record->subject->code }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ $record->subject->title }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 font-medium text-slate-700">{{ $record->section->label() }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                    <span class="block">{{ $record->academicYear->name }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ $record->semester->name }}</span>
                                </td>
                                {{-- <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $record->teacher->name }}</td> --}}
                                <td class="px-4 py-4"><span class="inline-flex min-w-9 justify-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $record->students_count }}</span></td>
                                <td class="px-4 py-4">
                                    <a class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50" href="{{ route('class-records.show', $record) }}">
                                        {{ __('Open record') }}
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" /></svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">{{ __('No class records found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $records->links() }}</div>
            </div>
        </div>
    </div>
    <x-class-record-export-modal :records="$exportRecords" />
</x-app-layout>
