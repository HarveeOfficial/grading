<x-app-layout>
    <x-slot name="header" class="w-full">
        <h2 class="text-xl font-semibold text-gray-800">{{ $classRecord->subject->code }} - {{ $classRecord->subject->title }}</h2>
    </x-slot>
    <div class="py-12">
        <div class="w-full space-y-5 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p data-sweet-success role="status" class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</p>
            @endif
            <div class="space-y-2 bg-white p-6 shadow-sm sm:rounded-lg">
                <p>{{ __('Units') }}: {{ $classRecord->subject->units }}</p>
                <p>{{ __('Course, year and section') }}: {{ $classRecord->section->label() }}</p>
                <p>{{ __('Academic year / semester') }}: {{ $classRecord->academicYear->name }} / {{ $classRecord->semester->name }}</p>
                <p>{{ __('Instructor') }}: {{ $classRecord->teacher->name }}</p>
                <p><a href="{{ route('grading.show', $classRecord) }}" class="text-sm text-indigo-700 underline">{{ __('Grading configuration') }}</a></p>
                <p><a href="{{ route('scores.excel', $classRecord) }}" class="text-sm text-indigo-700 underline">{{ __('Score sheet') }}</a></p>
                <a href="{{ route('class-records.index') }}" class="text-sm text-indigo-700 underline">{{ __('Back to class records') }}</a>
            </div>
            @can('update', $classRecord)
                <div class="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="font-semibold">{{ __('Enroll students') }}</h3>
                    <p class="text-sm text-gray-600">{{ __('Only active students currently assigned to this section can be enrolled. Changing their current section later does not remove them from this class.') }}</p>
                    <form method="POST" action="{{ route('class-records.students.store', $classRecord) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <x-input-label for="student_number" :value="__('Student number')" />
                            <x-text-input id="student_number" name="student_number" :value="old('student_number')" maxlength="50" required class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('student_number')" class="mt-2" />
                        </div>
                        <x-primary-button>{{ __('Enroll student') }}</x-primary-button>
                    </form>
                    <form method="POST" action="{{ route('class-records.students.section', $classRecord) }}" data-confirm="{{ __('Enroll all active students currently assigned to this section?') }}" data-sweet-confirm data-confirm-button="{{ __('Enroll') }}" data-cancel-button="{{ __('Cancel') }}" onsubmit="return confirm(this.dataset.confirm)">
                        @csrf
                        <button class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700" type="submit">{{ __('Enroll all active students in section') }}</button>
                    </form>
                </div>
            @endcan
            <div class="overflow-x-auto bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="mb-4 font-semibold">{{ __('Enrolled students') }}</h3>
                <form method="GET" action="{{ route('class-records.show', $classRecord) }}" class="mb-5 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="student-search" :value="__('Search name or student number')" />
                        <x-text-input id="student-search" name="search" type="search" class="mt-1 block w-full" :value="$search" maxlength="100" />
                    </div>
                    <x-primary-button>{{ __('Search') }}</x-primary-button>
                    @if ($search !== '')
                        <a href="{{ route('class-records.show', $classRecord) }}" class="text-sm text-gray-600 underline">{{ __('Clear') }}</a>
                    @endif
                </form>
                <table class="w-full text-left text-sm">
                    <thead class="border-b text-gray-600"><tr>
                        <th class="px-3 py-3">{{ __('Student number') }}</th>
                        <th class="px-3 py-3">{{ __('Name') }}</th>
                        <th class="px-3 py-3">{{ __('Status') }}</th>
                        @can('update', $classRecord)<th class="px-3 py-3">{{ __('Action') }}</th>@endcan
                    </tr></thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr class="border-b">
                                <td class="px-3 py-3">{{ $student->student_number }}</td>
                                <td class="px-3 py-3">{{ $student->last_name }}, {{ $student->first_name }} {{ $student->middle_name }}</td>
                                <td class="px-3 py-3">{{ $student->trashed() ? __('Archived') : __('Active') }}</td>
                                @can('update', $classRecord)
                                    <td class="px-3 py-3">
                                        <form method="POST" action="{{ route('class-records.students.destroy', [$classRecord, $student->id]) }}" data-confirm="{{ __('Remove this student and permanently delete ALL their scores and score history in this class record? This cannot be undone.') }}" data-sweet-confirm data-confirm-button="{{ __('Remove') }}" data-cancel-button="{{ __('Cancel') }}" onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-700 underline">{{ __('Remove') }}</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-gray-500">{{ $search !== '' ? __('No students match your search.') : __('No students enrolled.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-5">{{ $students->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
