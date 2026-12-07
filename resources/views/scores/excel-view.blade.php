<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">{{ __('Excel Score Sheet') }}: {{ $classRecord->subject->code }}</h2>
    </x-slot>
    <div class="py-8">
        <div data-save-notification role="status" aria-live="polite" aria-atomic="true" class="fixed right-4 top-4 z-50 hidden max-w-sm rounded-lg border border-gray-200 bg-white p-4 text-sm text-gray-800 shadow-lg"></div>
        <div class="mx-auto space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p role="status" class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex flex-wrap gap-4 text-sm">
                    <a data-score-navigation href="{{ route('class-records.show', $classRecord) }}" class="text-indigo-700 underline">{{ __('Back to class record') }}</a>
                    <a data-score-navigation href="{{ route('scores.summary', $classRecord) }}" class="font-medium text-indigo-700 underline">{{ __('Grade Summary') }}</a>
                    <a data-score-navigation href="{{ route('grading.show', $classRecord) }}" class="text-indigo-700 underline">{{ __('Grading configuration') }}</a>
                    <a data-score-navigation href="{{ route('scores.index', $classRecord) }}" class="text-indigo-700 underline">{{ __('Individual score entry') }}</a>
                    <a data-score-navigation href="{{ route('scores.history', $classRecord) }}" class="text-indigo-700 underline">{{ __('Score change history') }}</a>
                </div>
                <p class="text-sm text-gray-600">{{ __('Scores save automatically. Click a cell to enter scores. Blank scores count as zero and are flagged as missing.') }}</p>
                <p data-navigation-status role="alert" class="text-sm text-red-700"></p>
            </div>

            @php
                $periodsByName = $periods->keyBy('name');
                $scoreMap = $scores->keyBy(fn($score) => $score->student_id.'-'.$score->assessment_activity_id);
                $displayNumber = fn ($number) => $number === null ? '-' : rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');
                $requestedPeriod = request()->query('period');
                $activePeriod = in_array($requestedPeriod, ['midterm', 'final'], true) ? $requestedPeriod : 'midterm';
                $activeComponents = [
                    'midterm' => $periodsByName->get('midterm')?->gradingComponents->first()?->id,
                    'final' => $periodsByName->get('final')?->gradingComponents->first()?->id,
                ];
                $requestedComponent = old('activity_component', session('active_component', request()->query('component')));
                $requestedComponent = is_scalar($requestedComponent) ? (string) $requestedComponent : '';
                foreach (['midterm', 'final'] as $name) {
                    $component = $periodsByName->get($name)?->gradingComponents->first(fn ($item) => (string) $item->id === $requestedComponent);
                    if ($component) {
                        $activePeriod = $name;
                        $activeComponents[$name] = $component->id;
                        break;
                    }
                }
            @endphp

            <form method="GET" action="{{ route('scores.excel', $classRecord) }}" data-student-search-form class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm">
                <input type="hidden" name="period" value="{{ $activePeriod }}">
                @if ($activeComponents[$activePeriod] !== null)
                    <input type="hidden" name="component" value="{{ $activeComponents[$activePeriod] }}">
                @endif
                <div>
                    <x-input-label for="student-search" :value="__('Search name or student number')" />
                    <x-text-input id="student-search" name="search" type="search" class="mt-1 block w-full" :value="$search" maxlength="100" />
                </div>
                <x-primary-button>{{ __('Search') }}</x-primary-button>
                <a data-student-search-clear href="{{ route('scores.excel', ['classRecord' => $classRecord, 'period' => $activePeriod, 'component' => $activeComponents[$activePeriod]]) }}" class="text-sm text-gray-600 underline" @if ($search === '') hidden @endif>{{ __('Clear') }}</a>
            </form>

            <div data-grade-row class="space-y-4"
                x-data="{ activePeriod: @js($activePeriod), activeComponents: @js($activeComponents), hiddenActivities: {} }"
                @score-reveal.window="activePeriod = $event.detail.period; activeComponents[activePeriod] = $event.detail.component; hiddenActivities[$event.detail.activity] = false">
                <div role="tablist" aria-label="{{ __('Grading period') }}" x-show="true" style="display: none;" class="flex gap-2 rounded-lg bg-white p-2 shadow-sm">
                    @foreach (['midterm' => __('Midterm'), 'final' => __('Final')] as $name => $label)
                        <button type="button" role="tab" id="period-tab-{{ $name }}" aria-controls="period-panel-{{ $name }}"
                            :aria-selected="activePeriod === '{{ $name }}'" :tabindex="activePeriod === '{{ $name }}' ? 0 : -1" @click="activePeriod = '{{ $name }}'"
                            @keydown.arrow-right.prevent="const tab = $el.nextElementSibling || $el.parentElement.firstElementChild; tab.click(); tab.focus()"
                            @keydown.arrow-left.prevent="const tab = $el.previousElementSibling || $el.parentElement.lastElementChild; tab.click(); tab.focus()"
                            :class="activePeriod === '{{ $name }}' ? 'bg-indigo-700 text-white' : 'text-gray-700 hover:bg-gray-100'"
                            class="rounded-md px-4 py-2 text-sm font-semibold">{{ $label }}</button>
                    @endforeach
                </div>
                @foreach (['midterm' => __('Midterm'), 'final' => __('Final')] as $periodName => $periodLabel)
                    <section id="period-panel-{{ $periodName }}" role="tabpanel" aria-labelledby="period-tab-{{ $periodName }}"
                        x-show="activePeriod === '{{ $periodName }}'" class="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 class="text-lg font-semibold">{{ $periodLabel }}</h3>
                        </div>
                        @php
                            $period = $periodsByName->get($periodName);
                            $components = $period?->gradingComponents ?? collect();
                        @endphp
                        @if ($components->isEmpty())
                            <p class="text-sm text-gray-500">{{ __('No components configured.') }}</p>
                        @else
                            <div role="tablist" aria-label="{{ __('Assessment components') }}" x-show="true" style="display: none;" class="flex flex-wrap gap-2 border-b border-gray-200">
                                @foreach ($components as $component)
                                    <button type="button" role="tab" id="component-tab-{{ $component->id }}" aria-controls="component-panel-{{ $component->id }}"
                                        :aria-selected="activeComponents['{{ $periodName }}'] === {{ $component->id }}" :tabindex="activeComponents['{{ $periodName }}'] === {{ $component->id }} ? 0 : -1" @click="activeComponents['{{ $periodName }}'] = {{ $component->id }}"
                                        @keydown.arrow-right.prevent="const tab = $el.nextElementSibling || $el.parentElement.firstElementChild; tab.click(); tab.focus()"
                                        @keydown.arrow-left.prevent="const tab = $el.previousElementSibling || $el.parentElement.lastElementChild; tab.click(); tab.focus()"
                                        :class="activeComponents['{{ $periodName }}'] === {{ $component->id }} ? 'border-indigo-700 text-indigo-700' : 'border-transparent text-gray-600 hover:text-gray-900'"
                                        class="border-b-2 px-3 py-2 text-sm font-medium">{{ $component->name }}</button>
                                @endforeach
                            </div>
                            @foreach ($components as $component)
                                <div id="component-panel-{{ $component->id }}" role="tabpanel" aria-labelledby="component-tab-{{ $component->id }}"
                                    x-show="activeComponents['{{ $periodName }}'] === {{ $component->id }}" class="space-y-3">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <h4 class="font-semibold">{{ $component->name }} <span class="font-normal text-gray-500">({{ $displayNumber((float) $component->weight) }}%)</span></h4>
                                        @can('update', $classRecord)
                                            <details @if (old('activity_component') == $component->id) open @endif>
                                                <summary class="cursor-pointer text-sm font-medium text-indigo-700">{{ __('+ Add activity') }}</summary>
                                                <form method="POST" action="{{ route('scores.activities.store', [$classRecord, $period, $component]) }}" data-activity-form class="mt-3 space-y-3">
                                                    @csrf
                                                    <input type="hidden" name="activity_component" value="{{ $component->id }}">
                                                    <div class="flex flex-wrap gap-3">
                                                        <div>
                                                            <label for="name-{{ $component->id }}" class="block text-sm font-medium text-gray-700">{{ __('Activity name') }}</label>
                                                            <input id="name-{{ $component->id }}" name="name" type="text" maxlength="100" value="{{ old('activity_component') == $component->id ? old('name') : '' }}" required class="mt-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                        </div>
                                                        <div>
                                                            <label for="maximum-{{ $component->id }}" class="block text-sm font-medium text-gray-700">{{ __('Maximum score') }}</label>
                                                            <input id="maximum-{{ $component->id }}" name="maximum" type="number" min="0.000001" max="9999999999.999999" step="0.000001" value="{{ old('activity_component') == $component->id ? old('maximum') : '' }}" required class="mt-1 w-32 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                        </div>
                                                        <div class="flex items-end">
                                                            <x-primary-button>{{ __('Add') }}</x-primary-button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </details>
                                        @endcan
                                    </div>

                                    @if ($component->assessmentActivities->isNotEmpty())
                                        <details x-show="true" style="display: none;">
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
                                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                                        <table class="w-full text-sm">
                                            <thead class="bg-gray-50">
                                                <tr class="border-b">
                                                    <th class="sticky left-0 z-10 bg-gray-50 px-3 py-2 text-left font-semibold text-gray-900">{{ __('Student') }}</th>
                                                    @foreach ($component->assessmentActivities as $activity)
                                                        <th x-show="!hiddenActivities[{{ $activity->id }}]" class="px-3 py-2 text-center font-semibold text-gray-900">
                                                            <div class="whitespace-nowrap">{{ substr($activity->name, 0, 10) }}</div>
                                                            <div class="text-xs font-normal text-gray-600">/{{ $activity->maximum }}</div>
                                                        </th>
                                                    @endforeach
                                                    <th class="px-3 py-2 text-center font-semibold text-gray-900">{{ __('Raw') }}</th>
                                                    <th class="px-3 py-2 text-center font-semibold text-gray-900">{{ __('Max') }}</th>
                                                    <th class="px-3 py-2 text-center font-semibold text-gray-900">{{ __('Weighted') }}</th>
                                                    <th class="px-3 py-2 text-center font-semibold text-gray-900">{{ __('Exception') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody data-student-results="{{ $component->id }}">
                                                @forelse ($students as $student)
                                                    @php
                                                        $studentGrades = $gradesByStudent[$student->id] ?? null;
                                                        $componentResult = $studentGrades['periods'][$periodName]['components'][$component->id] ?? null;
                                                    @endphp
                                                    <tr data-component-student="{{ $student->id }}" data-component-id="{{ $component->id }}" class="border-b hover:bg-blue-50">
                                                        <td class="sticky left-0 z-10 bg-white px-3 py-2 font-medium text-gray-900 hover:bg-blue-50">
                                                            <div class="text-sm">{{ $student->last_name }}, {{ $student->first_name }}</div>
                                                            <div class="whitespace-nowrap text-xs text-gray-600">{{ $student->student_number }}</div>
                                                        </td>
                                                        @foreach ($component->assessmentActivities as $activity)
                                                            @php
                                                                $value = $scoreMap->get($student->id.'-'.$activity->id)?->value;
                                                                $cellKey = $student->id.'-'.$activity->id;
                                                                $oldScore = old('score_cell') === $cellKey && is_scalar(old('score')) ? old('score') : $value;
                                                            @endphp
                                                            @if (auth()->user()->can('update', $classRecord))
                                                                <td x-show="!hiddenActivities[{{ $activity->id }}]" class="px-2 py-1">
                                                                    <form method="POST" action="{{ route('scores.store', [$classRecord, $student->id, $activity]) }}" class="excel-score-form" data-cell-key="{{ $cellKey }}" data-student-id="{{ $student->id }}" data-period="{{ $periodName }}" data-component="{{ $component->id }}" data-activity-id="{{ $activity->id }}" data-student="{{ $student->last_name }}, {{ $student->first_name }}" data-activity="{{ $activity->name }}">
                                                                        @csrf
                                                                        <input type="hidden" name="score_cell" value="{{ $cellKey }}">
                                                                        <input name="score" data-saved="{{ $value ?? '' }}" type="number" step="0.000001" min="{{ $activity->allow_negative ? '-9999999999.999999' : '0' }}" max="{{ $activity->maximum }}" value="{{ $oldScore }}" placeholder="-" class="w-16 rounded border text-center {{ $value === null ? 'bg-yellow-100' : 'bg-white' }} text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                                    </form>
                                                                </td>
                                                            @else
                                                                <td x-show="!hiddenActivities[{{ $activity->id }}]" class="px-2 py-1 text-center text-sm">{{ $value ?? '-' }}</td>
                                                            @endif
                                                        @endforeach
                                                        <td data-result="raw" class="px-3 py-2 text-center text-sm font-medium">{{ $displayNumber($componentResult['raw'] ?? null) }}</td>
                                                        <td data-result="maximum" class="px-3 py-2 text-center text-sm font-medium">{{ $displayNumber($componentResult['maximum'] ?? null) }}</td>
                                                        <td data-result="weighted" class="px-3 py-2 text-center text-sm font-medium text-indigo-700">{{ $displayNumber($componentResult['weighted'] ?? null) }}</td>
                                                        <td data-result="exception" role="status" class="px-3 py-2 text-center text-xs text-amber-700">{{ ($componentResult['missing'] ?? false) ? __('Missing score(s).') : '' }}</td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="100" class="px-3 py-4 text-center text-sm text-gray-500">{{ $search !== '' ? __('No students match your search.') : __('No students enrolled.') }}</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </section>
                @endforeach
                <div data-score-pagination
                    x-effect="$el.querySelectorAll('a[href]').forEach(link => {
                        const url = new URL(link.href);
                        url.searchParams.set('period', activePeriod);
                        if (activeComponents[activePeriod] != null) {
                            url.searchParams.set('component', activeComponents[activePeriod]);
                        } else {
                            url.searchParams.delete('component');
                        }
                        link.href = url.toString();
                    })">{{ $students->links() }}</div>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const displayNumber = value => value === null ? '-' : Number(value).toFixed(6).replace(/\.?0+$/, '');
            const notification = document.querySelector('[data-save-notification]');
            let notificationTimer = null;
            let queue = Promise.resolve();
            let navigating = false;

            const updateGrades = (studentId, grades) => {
                for (const [name, period] of Object.entries(grades.periods)) {
                    for (const [id, component] of Object.entries(period.components)) {
                        const row = document.querySelector(`[data-component-student="${studentId}"][data-component-id="${id}"]`);
                        if (!row) continue;
                        for (const field of ['raw', 'maximum', 'weighted']) {
                            row.querySelector(`[data-result="${field}"]`).textContent = displayNumber(component[field]);
                        }
                        row.querySelector('[data-result="exception"]').textContent = component.missing ? 'Missing score(s).' : '';
                    }
                }
            };

            let forms = [];

            const updateNotification = () => {
                clearTimeout(notificationTimer);
                const invalid = forms.find(state => !state.input.checkValidity());
                const failed = forms.find(state => state.error && state.input.value !== state.saved);
                const pending = forms.some(state => state.pending > 0);
                const unsaved = forms.some(state => state.input.value !== state.saved);
                const problem = invalid || failed;

                notification.classList.remove('hidden');
                notification.classList.toggle('text-red-700', Boolean(problem));
                if (problem) {
                    const detail = invalid ? 'Invalid score.' : failed.error;
                    notification.textContent = `${problem.form.dataset.student} - ${problem.form.dataset.activity}: ${detail}`;
                } else if (pending) {
                    notification.textContent = 'Saving scores...';
                } else if (unsaved) {
                    notification.textContent = 'Unsaved scores';
                } else {
                    notification.textContent = 'Scores saved';
                    notificationTimer = setTimeout(() => notification.classList.add('hidden'), 2000);
                }
            };

            const save = (state) => {
                clearTimeout(state.timer);
                state.timer = null;

                if (!state.input.checkValidity()) {
                    updateNotification();
                    return false;
                }

                const value = state.input.value;
                if ((state.pending > 0 && value === state.queued) || (state.pending === 0 && value === state.saved)) {
                    return true;
                }

                const data = new FormData(state.form);
                data.set('score', value);
                state.pending++;
                state.queued = value;
                updateNotification();

                queue = queue.then(async () => {
                    try {
                        const response = await fetch(state.form.action, {
                            method: 'POST',
                            body: data,
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });

                        const result = await response.json();
                        if (!response.ok) {
                            throw new Error(result.errors?.score?.[0] || result.message || 'Score could not be saved.');
                        }

                        updateGrades(state.form.dataset.studentId, result.grades);
                        state.saved = value;
                        state.error = '';
                    } catch (error) {
                        state.error = error.message || 'Please try again.';
                    } finally {
                        state.pending--;
                        if (state.pending === 0) {
                            state.queued = null;
                            const saved = state.input.value === state.saved;
                            state.input.classList.toggle('bg-yellow-100', saved && state.saved === '');
                            state.input.classList.toggle('bg-white', saved && state.saved !== '');
                        }
                        updateNotification();
                    }
                });
                return true;
            };

            const initializeForms = () => {
                forms = Array.from(document.querySelectorAll('.excel-score-form'), form => {
                    const input = form.elements.score;
                    const state = {
                        form,
                        input,
                        saved: input.dataset.saved,
                        pending: 0,
                        queued: null,
                        timer: null,
                        error: ''
                    };
                    input.addEventListener('input', () => {
                        clearTimeout(state.timer);
                        state.error = '';
                        updateNotification();
                        state.timer = setTimeout(() => save(state), 500);
                    });
                    input.addEventListener('change', () => save(state));
                    form.addEventListener('submit', event => {
                        event.preventDefault();
                        save(state);
                    });
                    return state;
                });
            };
            initializeForms();

            const hasUnsaved = () => forms.some(state =>
                state.pending > 0 || state.input.value !== state.saved || !state.input.checkValidity()
            );

            window.addEventListener('beforeunload', event => {
                if (hasUnsaved()) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            const navigationStatus = document.querySelector('[data-navigation-status]');
            const revealScore = async state => {
                window.dispatchEvent(new CustomEvent('score-reveal', {
                    detail: {
                        period: state.form.dataset.period,
                        component: Number(state.form.dataset.component),
                        activity: Number(state.form.dataset.activityId),
                    },
                }));
                if (window.Alpine) await window.Alpine.nextTick();
                await new Promise(resolve => requestAnimationFrame(resolve));
                state.input.focus();
            };
            const flushScores = async () => {
                if (navigating) return false;
                navigationStatus.textContent = '';
                for (const state of forms) {
                    if (!save(state)) {
                        navigationStatus.textContent = 'Fix invalid scores before leaving.';
                        await revealScore(state);
                        return false;
                    }
                }

                navigating = true;
                forms.forEach(state => { state.input.readOnly = true; });
                navigationStatus.textContent = 'Saving scores...';

                await queue;

                if (hasUnsaved()) {
                    forms.forEach(state => { state.input.readOnly = false; });
                    navigating = false;
                    navigationStatus.textContent = 'Some scores were not saved. Retry before leaving.';
                    const failed = forms.find(state => state.input.value !== state.saved || !state.input.checkValidity());
                    if (failed) await revealScore(failed);
                    return false;
                }
                return true;
            };

            const navigate = async (url) => {
                if (await flushScores()) {
                    window.location.assign(url);
                }
            };

            document.querySelectorAll('[data-score-navigation]').forEach(link => {
                link.addEventListener('click', event => {
                    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                    event.preventDefault();
                    navigate(link.href);
                });
            });
            document.querySelectorAll('[data-activity-form]').forEach(form => {
                form.addEventListener('submit', async event => {
                    event.preventDefault();
                    if (await flushScores()) form.submit();
                });
            });
            const studentSearchForm = document.querySelector('[data-student-search-form]');
            const searchClear = document.querySelector('[data-student-search-clear]');
            const pagination = document.querySelector('[data-score-pagination]');
            const loadStudents = async url => {
                if (!await flushScores()) return;

                try {
                    navigationStatus.textContent = 'Loading students...';
                    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok || response.redirected) throw new Error('Unable to load students. Please try again.');
                    const next = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const currentResults = Array.from(document.querySelectorAll('[data-student-results]'));
                    const nextResults = Array.from(next.querySelectorAll('[data-student-results]'));
                    const nextPagination = next.querySelector('[data-score-pagination]');
                    if (!nextPagination || currentResults.length !== nextResults.length ||
                        currentResults.some((result, index) => result.dataset.studentResults !== nextResults[index].dataset.studentResults)) {
                        throw new Error('The score sheet changed. Reload the page to continue.');
                    }

                    currentResults.forEach((result, index) => {
                        result.innerHTML = nextResults[index].innerHTML;
                    });
                    pagination.innerHTML = nextPagination.innerHTML;
                    initializeForms();
                    const search = url.searchParams.get('search') || '';
                    studentSearchForm.elements.search.value = search;
                    searchClear.hidden = search === '';
                    navigationStatus.textContent = '';
                } catch (error) {
                    navigationStatus.textContent = error.message || 'Unable to load students. Please try again.';
                } finally {
                    forms.forEach(state => { state.input.readOnly = false; });
                    navigating = false;
                }
            };
            studentSearchForm.addEventListener('submit', event => {
                event.preventDefault();
                const url = new URL(studentSearchForm.action);
                url.searchParams.set('search', studentSearchForm.elements.search.value);
                loadStudents(url);
            });
            searchClear.addEventListener('click', event => {
                if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                loadStudents(new URL(studentSearchForm.action));
            });
            pagination.addEventListener('click', event => {
                const link = event.target.closest('a[href]');
                if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                loadStudents(new URL(link.href));
            });
        })();
    </script>
</x-app-layout>
