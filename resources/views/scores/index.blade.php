<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('Score sheet') }}: {{ $classRecord->subject->code }}</h2></x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-full space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p role="status" class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <div class="space-y-2 bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex flex-wrap gap-4 text-sm">
                    <a href="{{ route('class-records.show', $classRecord) }}" class="text-indigo-700 underline">{{ __('Back to class record') }}</a>
                    <a href="{{ route('grading.show', $classRecord) }}" class="text-indigo-700 underline">{{ __('Grading configuration') }}</a>
                    <a href="{{ route('scores.history', $classRecord) }}" class="text-indigo-700 underline">{{ __('Score change history') }}</a>
                </div>
                <p class="text-sm text-gray-600">{{ __('Blank scores are incomplete; zero is a score. Values save when changed, or use Save. Displayed calculations are rounded to six decimal places; remarks use the unrounded grade.') }}</p>
            </div>
            @php
                $periodsByName = $periods->keyBy('name');
                $displayNumber = fn ($number) => $number === null ? '-' : rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');
            @endphp
            <div class="overflow-x-auto bg-white p-4 shadow-sm sm:rounded-lg">
                <table class="w-full text-left text-sm">
                    <thead class="border-b text-gray-600">
                        <tr>
                            <th scope="col" class="min-w-32 px-3 py-3">{{ __('Student number') }}</th>
                            <th scope="col" class="min-w-48 px-3 py-3">{{ __('Student') }}</th>
                            @foreach (['midterm' => __('Midterm'), 'final' => __('Final')] as $periodName => $periodLabel)
                                @php($period = $periodsByName->get($periodName))
                                @foreach ($period?->gradingComponents ?? [] as $component)
                                    @foreach ($component->assessmentActivities as $activity)
                                        <th scope="col" class="min-w-44 px-3 py-3">
                                            {{ $periodLabel }} / {{ $component->name }} / {{ $activity->name }}<br>
                                            <span class="font-normal">{{ __('Maximum:') }} {{ $activity->maximum }}</span>
                                        </th>
                                    @endforeach
                                    <th scope="col" class="min-w-28 px-3 py-3">{{ $component->name }} {{ __('raw / max') }}</th>
                                    <th scope="col" class="min-w-28 px-3 py-3">{{ $component->name }} {{ __('weighted') }} ({{ $component->weight }}%)</th>
                                @endforeach
                                <th scope="col" class="min-w-28 px-3 py-3">{{ $periodLabel }} {{ __('grade') }}</th>
                            @endforeach
                            <th scope="col" class="min-w-28 px-3 py-3">{{ __('Overall grade') }}</th>
                            <th scope="col" class="min-w-28 px-3 py-3">{{ __('Remarks') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            @php($scoreMap = $scores->get($student->pivot->id, collect())->keyBy('assessment_activity_id'))
                            @php($grade = $grades[$student->id])
                            <tr class="border-b" data-grade-row>
                                <td class="px-3 py-3">{{ $student->student_number }}</td>
                                <td class="px-3 py-3">{{ $student->last_name }}, {{ $student->first_name }} {{ $student->middle_name }} @if($student->trashed()) ({{ __('Archived') }}) @endif</td>
                                @foreach (['midterm' => __('Midterm'), 'final' => __('Final')] as $periodName => $periodLabel)
                                    @php($period = $periodsByName->get($periodName))
                                    @foreach ($period?->gradingComponents ?? [] as $component)
                                        @foreach ($component->assessmentActivities as $activity)
                                            @php($value = $scoreMap->get($activity->id)?->value)
                                            @php($cellKey = $student->id.'-'.$activity->id)
                                            @php($oldScore = old('score_cell') === $cellKey && is_scalar(old('score')) ? old('score') : $value)
                                            <td class="px-3 py-3">
                                                @can('update', $classRecord)
                                                    <form method="POST" action="{{ route('scores.store', [$classRecord, $student->id, $activity]) }}" data-score-form class="space-y-1">
                                                        @csrf
                                                        <input type="hidden" name="score_cell" value="{{ $cellKey }}">
                                                        <label class="sr-only" for="score-{{ $student->id }}-{{ $activity->id }}">{{ $student->student_number }} - {{ $periodLabel }} - {{ $component->name }} - {{ $activity->name }}</label>
                                                        <input id="score-{{ $student->id }}-{{ $activity->id }}" name="score" type="number" step="0.000001" min="{{ $activity->allow_negative ? '-9999999999.999999' : '0' }}" max="{{ $activity->maximum }}" value="{{ $oldScore }}" class="w-28 rounded-md border-gray-300 text-sm {{ $value === null ? 'bg-yellow-50' : 'bg-white' }}">
                                                        <button type="submit" class="block text-xs text-indigo-700 underline">{{ __('Save') }}</button>
                                                        <span data-score-status role="status" class="block text-xs text-red-700"></span>
                                                    </form>
                                                @else
                                                    {{ $value ?? __('Missing') }}
                                                @endcan
                                            </td>
                                        @endforeach
                                        @php($componentResult = $grade['periods'][$periodName]['components'][$component->id] ?? null)
                                        <td class="px-3 py-3"><span data-result="component-{{ $component->id }}-raw">{{ $displayNumber($componentResult['raw'] ?? null) }}</span> / <span data-result="component-{{ $component->id }}-maximum">{{ $displayNumber($componentResult['maximum'] ?? null) }}</span></td>
                                        <td class="px-3 py-3" data-result="component-{{ $component->id }}-weighted">{{ $displayNumber($componentResult['weighted'] ?? null) }}</td>
                                    @endforeach
                                    <td class="px-3 py-3" data-result="period-{{ $periodName }}">{{ $grade['periods'][$periodName]['grade'] === null ? $grade['periods'][$periodName]['status'] : $displayNumber($grade['periods'][$periodName]['grade']) }}</td>
                                @endforeach
                                <td class="px-3 py-3" data-result="overall">{{ $grade['overall']['grade'] === null ? '-' : $displayNumber($grade['overall']['grade']) }}</td>
                                <td class="px-3 py-3" data-result="remark">{{ $grade['overall']['remark'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="20" class="px-3 py-6 text-gray-500">{{ __('No students enrolled.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-5">{{ $students->links() }}</div>
            </div>
        </div>
    </div>
    <script>
        (() => {
            const queues = new WeakMap();
            const displayNumber = value => value === null ? '-' : Number(value).toFixed(6).replace(/\.?0+$/, '');
            const setResult = (row, key, value) => {
                const element = row.querySelector(`[data-result="${key}"]`);
                if (element) element.textContent = value;
            };
            const updateGrades = (row, grades) => {
                for (const [name, period] of Object.entries(grades.periods)) {
                    for (const [id, component] of Object.entries(period.components)) {
                        for (const field of ['raw', 'maximum', 'weighted']) {
                            setResult(row, `component-${id}-${field}`, displayNumber(component[field]));
                        }
                    }
                    setResult(row, `period-${name}`, period.grade === null ? period.status : displayNumber(period.grade));
                }
                setResult(row, 'overall', displayNumber(grades.overall.grade));
                setResult(row, 'remark', grades.overall.remark);
            };
            document.querySelectorAll('[data-score-form]').forEach(form => {
                const input = form.elements.score;
                const button = form.querySelector('button');
                const status = form.querySelector('[data-score-status]');
                input.addEventListener('change', () => form.requestSubmit());
                form.addEventListener('submit', event => {
                    event.preventDefault();
                    const row = form.closest('[data-grade-row]');
                    const data = new FormData(form);
                    input.disabled = true;
                    button.disabled = true;
                    status.textContent = 'Saving...';
                    const task = (queues.get(row) || Promise.resolve()).then(async () => {
                        try {
                            const response = await fetch(form.action, {
                                method: 'POST',
                                body: data,
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            });
                            const result = await response.json();
                            if (!response.ok) throw new Error(result.errors?.score?.[0] || result.message || 'Score could not be saved.');
                            updateGrades(row, result.grades);
                            input.classList.toggle('bg-yellow-50', input.value === '');
                            input.classList.toggle('bg-white', input.value !== '');
                            status.textContent = 'Saved';
                        } catch (error) {
                            status.textContent = `Not saved: ${error.message || 'Please try again.'}`;
                        } finally {
                            input.disabled = false;
                            button.disabled = false;
                        }
                    });
                    queues.set(row, task);
                });
            });
        })();
    </script>
</x-app-layout>
