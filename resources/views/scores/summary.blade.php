<x-app-layout>
    <x-slot name="header" class="w-full">
        <h2 class="text-xl font-semibold text-gray-800">{{ __('Grade Summary') }}: {{ $classRecord->subject->code }}</h2>
    </x-slot>
    @php
        $displayNumber = fn ($number) => $number === null ? '-' : rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');
    @endphp
    <div class="py-8">
        <div class="mx-auto space-y-4 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap gap-2 rounded-lg bg-white p-2 shadow-sm text-sm">
                <a href="{{ route('scores.excel', $classRecord) }}" class="rounded-md px-4 py-2 text-gray-700 hover:bg-gray-100">{{ __('Score Sheet') }}</a>
                <a href="{{ route('scores.summary', $classRecord) }}" aria-current="page" class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white">{{ __('Grade Summary') }}</a>
                <a href="{{ route('scores.export', $classRecord) }}" class="ml-auto rounded-md border border-indigo-600 px-4 py-2 font-medium text-indigo-700 hover:bg-indigo-50">{{ __('Export full class record (XLSX)') }}</a>
                <a href="{{ route('scores.summary.pdf', $classRecord) }}" class="rounded-md border border-indigo-600 px-4 py-2 font-medium text-indigo-700 hover:bg-indigo-50">{{ __('Export summary (PDF)') }}</a>
                <a href="{{ route('class-records.show', $classRecord) }}" class=" px-4 py-2 text-indigo-700 underline">{{ __('Back to class record') }}</a>
            </div>

            <section class="bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr class="border-b">
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Student') }}</th>
                                <th class="px-3 py-2 text-center font-semibold text-gray-900">{{ __('Midterm') }}</th>
                                <th class="px-3 py-2 text-center font-semibold text-gray-900">{{ __('Final') }}</th>
                                <th class="px-3 py-2 text-center font-semibold text-gray-900">{{ __('Overall') }}</th>
                                <th class="px-3 py-2 text-center font-semibold text-gray-900">{{ __('Remarks') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $student)
                                @php($studentGrades = $gradesByStudent[$student->id])
                                <tr class="border-b hover:bg-blue-50">
                                    <td class="px-3 py-2 font-medium text-gray-900">
                                        <div class="text-sm">{{ $student->student_number }}</div>
                                        <div class="whitespace-nowrap text-xs text-gray-600">{{ $student->last_name }}, {{ $student->first_name }}</div>
                                    </td>
                                    <td class="px-3 py-2 text-center text-sm">
                                        <div>{{ $studentGrades['periods']['midterm']['grade'] === null ? $studentGrades['periods']['midterm']['status'] : $displayNumber($studentGrades['periods']['midterm']['grade']) }}</div>
                                        @if ($studentGrades['periods']['midterm']['missing'])
                                            <div class="text-xs text-amber-700">{{ __('Missing score(s).') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-center text-sm">
                                        <div>{{ $studentGrades['periods']['final']['grade'] === null ? $studentGrades['periods']['final']['status'] : $displayNumber($studentGrades['periods']['final']['grade']) }}</div>
                                        @if ($studentGrades['periods']['final']['missing'])
                                            <div class="text-xs text-amber-700">{{ __('Missing score(s).') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-center text-sm font-semibold {{ $studentGrades['overall']['remark'] === 'Passed' ? 'text-green-700' : 'text-red-700' }}">
                                        <div>{{ $displayNumber($studentGrades['overall']['grade']) }}</div>
                                        @if ($studentGrades['overall']['missing'])
                                            <div class="text-xs font-normal text-amber-700">{{ __('Missing score(s).') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-center text-sm font-medium">{{ $studentGrades['overall']['remark'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-4 text-center text-sm text-gray-500">{{ __('No students enrolled.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            <div>{{ $students->links() }}</div>
        </div>
    </div>
</x-app-layout>
