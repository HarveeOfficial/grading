<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('Score sheet') }}: {{ $classRecord->subject->code }}</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p role="status" class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <div class="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex flex-wrap gap-4 text-sm">
                    <a data-score-navigation href="{{ route('class-records.show', $classRecord) }}" class="text-indigo-700 underline">{{ __('Back to class record') }}</a>
                    <a data-score-navigation href="{{ route('grading.show', $classRecord) }}" class="text-indigo-700 underline">{{ __('Grading configuration') }}</a>
                    <a data-score-navigation href="{{ route('scores.excel', $classRecord) }}" class="text-indigo-700 underline">{{ __('Excel-style score sheet') }}</a>
                    <a data-score-navigation href="{{ route('scores.history', $classRecord) }}" class="text-indigo-700 underline">{{ __('Score change history') }}</a>
                </div>
                @if ($student)
                    <form method="GET" action="{{ route('scores.index', $classRecord) }}" data-student-selector class="flex flex-wrap items-end gap-3">
                        <div class="min-w-64 flex-1">
                            <x-input-label for="student-search" :value="__('Search name or student number')" />
                            <x-text-input id="student-search" data-student-search type="search" class="mt-1 block w-full" autocomplete="off" />
                        </div>
                        <div class="min-w-64 flex-1">
                            <x-input-label for="student" :value="__('Student')" />
                            <select id="student" name="student" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($students as $option)
                                    <option value="{{ $option->id }}" @selected($option->id === $student->id)>{{ $option->student_number }} - {{ $option->last_name }}, {{ $option->first_name }} {{ $option->middle_name }}{{ $option->trashed() ? ' ('.__('Archived').')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-primary-button>{{ __('Open') }}</x-primary-button>
                        @if ($previousStudent)
                            <a data-score-navigation href="{{ route('scores.index', ['classRecord' => $classRecord, 'student' => $previousStudent->id]) }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700">{{ __('Previous') }}</a>
                        @endif
                        @if ($nextStudent)
                            <a data-score-navigation href="{{ route('scores.index', ['classRecord' => $classRecord, 'student' => $nextStudent->id]) }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700">{{ __('Next student') }}</a>
                        @endif
                    </form>
                    <p class="text-sm text-gray-600">{{ __('Scores save automatically. Press Enter or Tab to move to the next activity. Blank scores count as zero and are flagged as missing.') }}</p>
                @else
                    <p class="text-sm text-gray-600">{{ __('No students enrolled.') }}</p>
                @endif
                <p data-navigation-status role="alert" class="text-sm text-red-700"></p>
            </div>
                @php
                    $periodsByName = $periods->keyBy('name');
                    $scoreMap = $scores->keyBy('assessment_activity_id');
                    $displayNumber = fn ($number) => $number === null ? '-' : rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');
                @endphp
                <div data-grade-row class="space-y-4" x-data="{ hiddenActivities: {} }"
                    @score-reveal.window="hiddenActivities[$event.detail.activity] = false">
                    @foreach (['midterm' => __('Midterm'), 'final' => __('Final')] as $periodName => $periodLabel)
                        @php($period = $periodsByName->get($periodName))
                        <section class="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h3 class="text-lg font-semibold">{{ $periodLabel }}</h3>
                                @if ($student)
                                    <p class="text-sm font-semibold">{{ __('Grade:') }} <span data-result="period-{{ $periodName }}">{{ $grade['periods'][$periodName]['grade'] === null ? $grade['periods'][$periodName]['status'] : $displayNumber($grade['periods'][$periodName]['grade']) }}</span></p>
                                    <p data-result="period-{{ $periodName }}-exception" role="status" class="text-sm text-amber-700">{{ $grade['periods'][$periodName]['missing'] ? __('Missing score(s). Blank scores count as zero.') : '' }}</p>
                                @endif
                            </div>
                            @forelse ($period?->gradingComponents ?? [] as $component)
                                @php($componentResult = $grade['periods'][$periodName]['components'][$component->id] ?? null)
                                <div class="rounded-md border border-gray-200 p-4">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <h4 class="font-semibold">{{ $component->name }} <span class="font-normal text-gray-500">({{ $displayNumber((float) $component->weight) }}%)</span></h4>
                                        <p class="text-sm text-gray-600">
                                            {{ __('Raw:') }} <span data-result="component-{{ $component->id }}-raw">{{ $displayNumber($componentResult['raw'] ?? null) }}</span> / <span data-result="component-{{ $component->id }}-maximum">{{ $displayNumber($componentResult['maximum'] ?? null) }}</span>
                                            &middot; {{ __('Weighted:') }} <span data-result="component-{{ $component->id }}-weighted">{{ $displayNumber($componentResult['weighted'] ?? null) }}</span>
                                        </p>
                                    </div>
                                    @can('update', $classRecord)
                                        <details class="mt-3" @if (old('activity_component') == $component->id) open @endif>
                                            <summary class="cursor-pointer text-sm font-medium text-indigo-700">{{ __('+ Add activity') }}</summary>
                                            <form method="POST" action="{{ route('scores.activities.store', [$classRecord, $period, $component]) }}" data-activity-form class="mt-3 space-y-3">
                                                @csrf
                                                <input type="hidden" name="activity_component" value="{{ $component->id }}">
                                                <div>
                                                    <label for="name-{{ $component->id }}" class="block text-sm font-medium text-gray-700">{{ __('Activity name') }}</label>
                                                    <input id="name-{{ $component->id }}" name="name" type="text" maxlength="100" value="{{ old('activity_component') == $component->id ? old('name') : '' }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                </div>
                                                <div>
                                                    <label for="maximum-{{ $component->id }}" class="block text-sm font-medium text-gray-700">{{ __('Maximum possible score') }}</label>
                                                    <input id="maximum-{{ $component->id }}" name="maximum" type="number" min="0.000001" max="9999999999.999999" step="0.000001" value="{{ old('activity_component') == $component->id ? old('maximum') : '' }}" required class="mt-1 block w-40 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                </div>
                                                <x-primary-button>{{ __('Add') }}</x-primary-button>
                                            </form>
                                            <p class="mt-2 text-sm text-gray-600">{{ __('This activity will be added for every student in this class.') }}</p>
                                        </details>
                                    @endif
                                    @if ($component->assessmentActivities->isNotEmpty())
                                        <details class="mt-3" x-show="true" style="display: none;">
                                            <summary class="cursor-pointer text-sm font-medium text-indigo-700">{{ __('Show or hide activities') }}</summary>
                                            <div class="mt-2 flex flex-wrap gap-4">
                                                @foreach ($component->assessmentActivities as $activity)
                                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                                        <input type="checkbox" checked :checked="!hiddenActivities[{{ $activity->id }}]" @change="hiddenActivities[{{ $activity->id }}] = !$event.target.checked" class="rounded border-gray-300 text-indigo-600">
                                                        {{ $activity->name }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endif
                                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @forelse ($component->assessmentActivities as $activity)
                                            @php($value = $scoreMap->get($activity->id)?->value)
                                            @php($cellKey = ($student?->id ?? '').'-'.$activity->id)
                                            @php($oldScore = old('score_cell') === $cellKey && is_scalar(old('score')) ? old('score') : $value)
                                            @if ($student && auth()->user()->can('update', $classRecord))
                                                <form method="POST" action="{{ route('scores.store', [$classRecord, $student->id, $activity]) }}" data-score-form data-activity-id="{{ $activity->id }}" x-show="!hiddenActivities[{{ $activity->id }}]" class="rounded-md bg-gray-50 p-3">
                                                    @csrf
                                                    <input type="hidden" name="score_cell" value="{{ $cellKey }}">
                                                    <label for="score-{{ $activity->id }}" class="block text-sm font-medium text-gray-700">{{ $activity->name }} <span class="font-normal text-gray-500">/ {{ $activity->maximum }}</span></label>
                                                    <div class="mt-1 flex items-center gap-2">
                                                        <input id="score-{{ $activity->id }}" name="score" data-saved="{{ $value ?? '' }}" type="number" step="0.000001" min="{{ $activity->allow_negative ? '-9999999999.999999' : '0' }}" max="{{ $activity->maximum }}" value="{{ $oldScore }}" placeholder="{{ __('Missing') }}" class="w-32 rounded-md border-gray-300 text-sm {{ $value === null ? 'bg-yellow-50' : 'bg-white' }}">
                                                        <button type="submit" class="text-sm text-indigo-700 underline">{{ __('Save') }}</button>
                                                    </div>
                                                    <span data-score-status role="status" class="block text-xs text-red-700"></span>
                                                </form>
                                            @else
                                                <div x-show="!hiddenActivities[{{ $activity->id }}]" class="rounded-md bg-gray-50 p-3 text-sm">
                                                    <p class="font-medium">{{ $activity->name }} / {{ $activity->maximum }}</p>
                                                    <p class="mt-1">{{ $value ?? __('Missing') }}</p>
                                                </div>
                                            @endcan
                                        @empty
                                            <p class="text-sm text-gray-500">{{ __('No activities configured.') }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">{{ __('No components configured.') }}</p>
                            @endforelse
                        </section>
                    @endforeach
                    @if ($student)
                    <div class="flex flex-wrap gap-6 bg-white p-6 text-sm shadow-sm sm:rounded-lg">
                        <p>{{ __('Overall grade:') }} <strong data-result="overall">{{ $displayNumber($grade['overall']['grade']) }}</strong></p>
                        <p>{{ __('Remarks:') }} <strong data-result="remark">{{ $grade['overall']['remark'] }}</strong></p>
                        <p data-result="overall-exception" role="status" class="text-amber-700">{{ $grade['overall']['missing'] ? __('Missing score(s). Blank scores count as zero.') : '' }}</p>
                        <p class="text-gray-500">{{ __('Displayed values are rounded to six decimal places; remarks use the unrounded grade.') }}</p>
                    </div>
                    @endif
                </div>
        </div>
    </div>
    <script>
        (() => {
            const row = document.querySelector('[data-grade-row]');
            if (!row) return;

            const displayNumber = value => value === null ? '-' : Number(value).toFixed(6).replace(/\.?0+$/, '');
            const setResult = (key, value) => {
                const element = row.querySelector(`[data-result="${key}"]`);
                if (element) element.textContent = value;
            };
            const updateGrades = grades => {
                for (const [name, period] of Object.entries(grades.periods)) {
                    for (const [id, component] of Object.entries(period.components)) {
                        for (const field of ['raw', 'maximum', 'weighted']) {
                            setResult(`component-${id}-${field}`, displayNumber(component[field]));
                        }
                    }
                    setResult(`period-${name}`, period.grade === null ? period.status : displayNumber(period.grade));
                    setResult(`period-${name}-exception`, period.missing ? 'Missing score(s). Blank scores count as zero.' : '');
                }
                setResult('overall', displayNumber(grades.overall.grade));
                setResult('remark', grades.overall.remark);
                setResult('overall-exception', grades.overall.missing ? 'Missing score(s). Blank scores count as zero.' : '');
            };

            let queue = Promise.resolve();
            let navigating = false;
            const states = Array.from(row.querySelectorAll('[data-score-form]'), form => {
                const input = form.elements.score;
                const button = form.querySelector('button');
                button.hidden = true;
                return { form, input, button, status: form.querySelector('[data-score-status]'), saved: input.dataset.saved, pending: 0, queued: null, timer: null, error: '' };
            });
            const save = state => {
                clearTimeout(state.timer);
                state.timer = null;
                if (!state.input.checkValidity()) {
                    state.status.textContent = 'Invalid score. Check the allowed range and decimal places.';
                    state.button.hidden = false;
                    return false;
                }
                const value = state.input.value;
                if ((state.pending > 0 && value === state.queued) || (state.pending === 0 && value === state.saved)) return true;

                const data = new FormData(state.form);
                data.set('score', value);
                state.pending++;
                state.queued = value;
                state.status.textContent = 'Saving...';
                state.button.hidden = true;
                queue = queue.then(async () => {
                    try {
                        const response = await fetch(state.form.action, {
                            method: 'POST',
                            body: data,
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        const result = await response.json();
                        if (!response.ok) throw new Error(result.errors?.score?.[0] || result.message || 'Score could not be saved.');
                        state.saved = value;
                        state.error = '';
                        updateGrades(result.grades);
                    } catch (error) {
                        state.error = error.message || 'Please try again.';
                    } finally {
                        state.pending--;
                        if (state.pending === 0) {
                            state.queued = null;
                            const saved = state.input.value === state.saved;
                            state.input.classList.toggle('bg-yellow-50', saved && state.saved === '');
                            state.input.classList.toggle('bg-white', saved && state.saved !== '');
                            state.status.textContent = saved ? 'Saved' : (state.error ? `Not saved: ${state.error}` : 'Unsaved');
                            state.button.hidden = saved || !state.error;
                        }
                    }
                });
                return true;
            };
            states.forEach((state, index) => {
                state.input.addEventListener('input', () => {
                    clearTimeout(state.timer);
                    state.status.textContent = 'Unsaved';
                    state.timer = setTimeout(() => save(state), 400);
                });
                state.input.addEventListener('change', () => save(state));
                state.input.addEventListener('keydown', event => {
                    if (event.key !== 'Enter') return;
                    event.preventDefault();
                    const next = states.slice(index + 1).find(next => next.input.getClientRects().length > 0);
                    if (save(state) && next) {
                        next.input.focus();
                        next.input.select();
                    }
                });
                state.form.addEventListener('submit', event => {
                    event.preventDefault();
                    save(state);
                });
            });
            const hasUnsaved = () => states.some(state => state.pending > 0 || state.input.value !== state.saved || !state.input.checkValidity());
            window.addEventListener('beforeunload', event => {
                if (hasUnsaved()) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
            const navigationStatus = document.querySelector('[data-navigation-status]');
            const revealScore = async state => {
                window.dispatchEvent(new CustomEvent('score-reveal', {
                    detail: { activity: Number(state.form.dataset.activityId) },
                }));
                if (window.Alpine) await window.Alpine.nextTick();
                await new Promise(resolve => requestAnimationFrame(resolve));
                state.input.focus();
            };
            const flushScores = async () => {
                if (navigating) return false;
                navigationStatus.textContent = '';
                for (const state of states) {
                    if (!save(state)) {
                        navigationStatus.textContent = 'Fix the invalid score before leaving.';
                        await revealScore(state);
                        return false;
                    }
                }
                navigating = true;
                states.forEach(state => { state.input.readOnly = true; });
                navigationStatus.textContent = 'Saving scores...';
                await queue;
                if (hasUnsaved()) {
                    states.forEach(state => { state.input.readOnly = false; });
                    navigating = false;
                    navigationStatus.textContent = 'Some scores were not saved. Retry before leaving.';
                    const failed = states.find(state => state.input.value !== state.saved || !state.input.checkValidity());
                    if (failed) await revealScore(failed);
                    return false;
                }
                return true;
            };
            const navigate = async url => {
                if (await flushScores()) {
                    window.location.assign(url);
                } else if (selector) {
                    selector.elements.student.value = selector.dataset.currentStudent;
                }
            };
            document.querySelectorAll('[data-score-navigation]').forEach(link => {
                link.addEventListener('click', event => {
                    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                    event.preventDefault();
                    navigate(link.href);
                });
            });
            const selector = document.querySelector('[data-student-selector]');
            if (selector) selector.dataset.currentStudent = selector.elements.student.value;
            const studentSearch = selector?.querySelector('[data-student-search]');
            studentSearch?.addEventListener('input', () => {
                const search = studentSearch.value.trim().toLowerCase();
                Array.from(selector.elements.student.options).forEach(option => {
                    option.hidden = search !== '' && !option.selected && !option.text.toLowerCase().includes(search);
                });
            });
            selector?.addEventListener('submit', event => {
                event.preventDefault();
                const url = new URL(selector.action);
                url.searchParams.set('student', selector.elements.student.value);
                navigate(url.toString());
            });
            selector?.elements.student.addEventListener('change', () => selector.requestSubmit());
            row.querySelectorAll('[data-activity-form]').forEach(form => {
                form.addEventListener('submit', async event => {
                    event.preventDefault();
                    if (await flushScores()) form.submit();
                });
            });
        })();
    </script>
</x-app-layout>
