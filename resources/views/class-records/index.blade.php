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
            <div class="overflow-x-auto bg-white p-6 shadow-sm sm:rounded-lg">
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
                <div class="mt-5">{{ $records->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
