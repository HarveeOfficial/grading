<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('Import students') }}</h2></x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg">
                <p class="text-sm text-gray-700">{{ __('Upload a CSV or .xlsx file with the following four columns in this order:') }}</p>
                <p class="break-words font-mono text-sm">student_number, first_name, middle_name, last_name</p>
                <p class="text-sm text-gray-700">{{ __('Use the first worksheet only; format student numbers as text to preserve leading zeroes. Middle names may be blank. Maximum: 2,000 rows and 5 MB. Existing numbers, including archived students, are skipped and reported.') }}</p>
                <form method="POST" action="{{ route('students.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <x-input-label for="file" :value="__('CSV or Excel file')" />
                        <input id="file" name="file" type="file" accept=".csv,.xlsx" required class="mt-1 block w-full text-sm text-gray-700" />
                        <x-input-error :messages="$errors->get('file')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="section_id" :value="__('Current course, year and section for new students (optional)')" />
                        <select id="section_id" name="section_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Not assigned') }}</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected(old('section_id') == $section->id)>{{ $section->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('section_id')" class="mt-2" />
                    </div>
                    <div class="flex items-center gap-4">
                        <x-primary-button>{{ __('Import') }}</x-primary-button>
                        <a href="{{ route('students.index') }}" class="text-sm text-gray-600 underline">{{ __('Back to students') }}</a>
                    </div>
                </form>
                @if (session('import_report'))
                    @php($report = session('import_report'))
                    <section aria-live="polite" class="rounded-md bg-gray-50 p-4">
                        <h3 class="font-semibold text-gray-800">{{ __('Import results') }}</h3>
                        <p class="mt-2 text-sm">{{ __('Imported:') }} {{ $report['imported'] }}. {{ __('Skipped:') }} {{ count($report['issues']) }}.</p>
                        @if ($report['issues'])
                            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-gray-700">
                                @foreach ($report['issues'] as $issue)
                                    <li>{{ __('Row') }} {{ $issue['row'] }}: {{ $issue['message'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
