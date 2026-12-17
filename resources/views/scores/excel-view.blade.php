<x-app-layout>
    <x-slot name="header" class="w-full">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">{{ __('Gradebook') }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('Excel Score Sheet') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $classRecord->subject->code }} &middot; {{ $classRecord->subject->title }}</p>
        </div>
    </x-slot>
    <div class="py-8">
        <div data-save-notification role="status" aria-live="polite" aria-atomic="true" class="fixed right-4 top-4 z-50 hidden max-w-sm rounded-lg border border-gray-200 bg-white p-4 text-sm text-gray-800 shadow-lg"></div>
        <div class="mx-auto space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p data-sweet-success role="status" class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="space-y-4 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap gap-4 text-sm">
                    <a data-score-navigation href="{{ route('class-records.show', $classRecord) }}" class="text-indigo-700 underline">{{ __('Back to class record') }}</a>
                    <a data-score-navigation href="{{ route('scores.summary', $classRecord) }}" class="font-medium text-indigo-700 underline">{{ __('Grade Summary') }}</a>
                    <a data-score-navigation href="{{ route('grading.show', $classRecord) }}" class="text-indigo-700 underline">{{ __('Grading configuration') }}</a>
                    <a data-score-navigation href="{{ route('scores.history', $classRecord) }}" class="text-indigo-700 underline">{{ __('Score change history') }}</a>
                </div>
                <p class="text-sm text-gray-600">{{ __('Scores save automatically. Enter scores in 0.1-point increments; whole numbers are fine. Scroll horizontally to see all components. Blank scores count as zero and are flagged as missing.') }}</p>
                <p class="text-sm text-gray-600">{{ __('Values are rounded to one decimal for display. Select a score to edit its exact value.') }}</p>
                <p class="text-sm text-gray-600">{{ __('Press Enter to move to the next student for the same activity.') }}</p>
                <p data-navigation-status role="alert" class="text-sm text-red-700"></p>
            </div>

            @php
                $periodsByName = $periods->keyBy('name');
                $scoreMap = $scores->keyBy(fn($score) => $score->student_id.'-'.$score->assessment_activity_id);
                $displayNumber = fn ($number) => $number === null ? '-' : number_format((float) $number, 1, '.', '');
                $requestedPeriod = request()->query('period');
                $activePeriod = in_array($requestedPeriod, ['midterm', 'final'], true) ? $requestedPeriod : 'midterm';
                $viewMode = in_array(request()->query('view'), ['full', 'combined', 'tabs'], true)
                    ? request()->query('view')
                    : 'tabs';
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

            <div data-grade-row class="space-y-4"
                x-data="{ activePeriod: @js($activePeriod), activeComponents: @js($activeComponents), viewMode: @js($viewMode), hiddenActivities: {}, periodVisible(period) { return this.viewMode === 'combined' || this.activePeriod === period }, componentVisible(period, component) { return this.periodVisible(period) && (this.viewMode !== 'tabs' || this.activeComponents[period] === component) } }"
                x-effect="const url = new URL(window.location.href);
                    url.searchParams.set('view', viewMode);
                    url.searchParams.set('period', activePeriod);
                    if (activeComponents[activePeriod] != null) {
                        url.searchParams.set('component', activeComponents[activePeriod]);
                    } else {
                        url.searchParams.delete('component');
                    }
                    window.history.replaceState(window.history.state, '', url);
                    document.querySelectorAll('[data-student-search-form]').forEach(form => {
                        form.elements.view.value = viewMode;
                        form.elements.period.value = activePeriod;
                        form.elements.component.value = activeComponents[activePeriod] ?? '';
                    })"
                @score-reveal.window="activePeriod = $event.detail.period; activeComponents[activePeriod] = $event.detail.component; hiddenActivities[$event.detail.activity] = false">
                <div x-show="true" style="display: none;" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3">
                    <p class="px-1 text-sm font-medium text-slate-600">{{ __('Score sheet view') }}</p>
                    <div class="inline-flex rounded-lg bg-slate-100 p-1" role="group" aria-label="{{ __('Score sheet view') }}">
                        <button type="button" @click="viewMode = 'full'" :aria-pressed="viewMode === 'full'" :class="viewMode === 'full' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="rounded-md px-4 py-2 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ __('Full view') }}</button>
                        <button type="button" @click="viewMode = 'combined'" :aria-pressed="viewMode === 'combined'" :class="viewMode === 'combined' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="rounded-md px-4 py-2 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ __('Full View (Midterm and Final)') }}</button>
                        <button type="button" @click="viewMode = 'tabs'" :aria-pressed="viewMode === 'tabs'" :class="viewMode === 'tabs' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="rounded-md px-4 py-2 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ __('Tab view') }}</button>
                    </div>
                </div>
                <div role="tablist" aria-label="{{ __('Grading period') }}" x-show="viewMode !== 'combined'" style="display: none;" class="flex gap-2 rounded-lg bg-white p-2 shadow-sm">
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
                        x-show="viewMode !== 'combined' && activePeriod === '{{ $periodName }}'" class="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-600">{{ __('Class record') }}</p>
                                <h3 class="mt-1 text-xl font-bold text-slate-900">{{ $periodLabel }} {{ __('gradebook') }}</h3>
                            </div>
                            <p class="text-xs text-slate-500">{{ __('Select a component to view its scores and manage its activities') }}</p>
                        </div>
                        <form method="GET" action="{{ route('scores.excel', $classRecord) }}" data-student-search-form class="flex flex-wrap items-end gap-3 rounded-lg bg-slate-50 p-4">
                            <input type="hidden" name="period" value="{{ $periodName }}">
                            <input type="hidden" name="view" value="{{ $viewMode }}">
                            <input type="hidden" name="component" value="{{ $activeComponents[$periodName] }}">
                            <div>
                                <x-input-label for="student-search-{{ $periodName }}" :value="__('Search name or student number')" />
                                <x-text-input id="student-search-{{ $periodName }}" name="search" type="search" class="mt-1 block w-full" :value="$search" maxlength="100" />
                            </div>
                            <x-primary-button>{{ __('Search') }}</x-primary-button>
                            <a data-student-search-clear href="{{ route('scores.excel', ['classRecord' => $classRecord, 'period' => $periodName, 'view' => $viewMode, 'component' => $activeComponents[$periodName]]) }}" class="text-sm text-gray-600 underline" @if ($search === '') hidden @endif>{{ __('Clear') }}</a>
                        </form>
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
                                        :aria-selected="activeComponents['{{ $periodName }}'] === {{ $component->id }}" :tabindex="activeComponents['{{ $periodName }}'] === {{ $component->id }} ? 0 : -1" @click="activeComponents['{{ $periodName }}'] = {{ $component->id }}; viewMode = 'tabs'"
                                        @keydown.arrow-right.prevent="const tab = $el.nextElementSibling || $el.parentElement.firstElementChild; tab.click(); tab.focus()"
                                        @keydown.arrow-left.prevent="const tab = $el.previousElementSibling || $el.parentElement.lastElementChild; tab.click(); tab.focus()"
                                        :class="activeComponents['{{ $periodName }}'] === {{ $component->id }} ? 'border-indigo-700 text-indigo-700' : 'border-transparent text-gray-600 hover:text-gray-900'"
                                        class="border-b-2 px-3 py-2 text-sm font-medium">{{ $component->name }}</button>
                                @endforeach
                            </div>
                            @foreach ($components as $component)
                                <div id="component-panel-{{ $component->id }}" role="tabpanel" aria-labelledby="component-tab-{{ $component->id }}"
                                    x-show="viewMode !== 'combined' && activeComponents['{{ $periodName }}'] === {{ $component->id }}" class="space-y-3">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <h4 class="font-semibold">{{ $component->name }} <span class="font-normal text-gray-500">({{ $displayNumber((float) $component->weight) }}%)</span></h4>
                                        @can('updateGrading', $classRecord)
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
                                </div>
                            @endforeach
                        @endif
                    </section>
                @endforeach
                <section class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 x-show="viewMode === 'combined'" class="mb-4 text-xl font-bold text-slate-900">{{ __('Midterm and Final gradebook') }}</h3>
                    <form method="GET" action="{{ route('scores.excel', $classRecord) }}" data-student-search-form x-show="viewMode === 'combined'" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-slate-50 p-4">
                        <input type="hidden" name="period" value="{{ $activePeriod }}">
                        <input type="hidden" name="view" value="combined">
                        <input type="hidden" name="component" value="{{ $activeComponents[$activePeriod] }}">
                        <div>
                            <x-input-label for="student-search-combined" :value="__('Search name or student number')" />
                            <x-text-input id="student-search-combined" name="search" type="search" class="mt-1 block w-full" :value="$search" maxlength="100" />
                        </div>
                        <x-primary-button>{{ __('Search') }}</x-primary-button>
                        <a data-student-search-clear href="{{ route('scores.excel', ['classRecord' => $classRecord, 'period' => $activePeriod, 'view' => 'combined', 'component' => $activeComponents[$activePeriod]]) }}" class="text-sm text-gray-600 underline" @if ($search === '') hidden @endif>{{ __('Clear') }}</a>
                    </form>
                            <div class="overflow-x-auto rounded-xl border border-slate-300" tabindex="0" role="region" aria-label="{{ __('Gradebook; scroll horizontally to view all components') }}">
                                <table class="gradebook-table w-full text-sm">
                                    <thead>
                                        <tr>
                                            <th colspan="4" scope="colgroup" class="gradebook-profile">{{ __('Profile details') }}</th>
                                            @foreach (['midterm' => __('Midterm'), 'final' => __('Final')] as $periodName => $periodLabel)
                                            @php
                                                $components = $periodsByName->get($periodName)?->gradingComponents ?? collect();
                                            @endphp
                                            @foreach ($components as $component)
                                                <th scope="colgroup" class="gradebook-group gradebook-color-{{ $loop->index % 4 }}"
                                                    x-show="componentVisible('{{ $periodName }}', {{ $component->id }})"
                                                    colspan="{{ $component->assessmentActivities->count() + 4 }}"
                                                    :colspan="{{ $component->assessmentActivities->count() + 4 }} - (viewMode === 'combined' ? 0 : [{{ $component->assessmentActivities->pluck('id')->join(',') }}].filter(id => hiddenActivities[id]).length)">
                                                    <span x-show="viewMode === 'combined'">{{ $periodLabel }} - </span>{{ $component->name }}
                                                </th>
                                            @endforeach
                                            <th rowspan="2" scope="col" x-show="periodVisible('{{ $periodName }}')" class="gradebook-final">{{ $periodLabel }}<br>{{ __('grade') }}</th>
                                            @endforeach
                                        </tr>
                                        <tr>
                                            <th scope="col" class="gradebook-profile">{{ __('No.') }}</th>
                                            <th scope="col" class="gradebook-profile">{{ __('ID number') }}</th>
                                            <th scope="col" class="gradebook-profile gradebook-student">{{ __('Student name') }}</th>
                                            <th scope="col" class="gradebook-profile">{{ __('Section') }}</th>
                                            @foreach (['midterm', 'final'] as $periodName)
                                            @php
                                                $components = $periodsByName->get($periodName)?->gradingComponents ?? collect();
                                            @endphp
                                            @foreach ($components as $component)
                                                @php
                                                    $color = $loop->index % 4;
                                                @endphp
                                                @foreach ($component->assessmentActivities as $activity)
                                                    <th scope="col" x-show="componentVisible('{{ $periodName }}', {{ $component->id }}) && (viewMode === 'combined' || !hiddenActivities[{{ $activity->id }}])" class="gradebook-activity gradebook-color-{{ $color }}">
                                                        <span>{{ $activity->name }}</span>
                                                        <small>/ {{ $displayNumber((float) $activity->maximum) }}</small>
                                                    </th>
                                                @endforeach
                                                <th scope="col" x-show="componentVisible('{{ $periodName }}', {{ $component->id }})" class="gradebook-color-{{ $color }}">{{ __('Raw') }}</th>
                                                <th scope="col" x-show="componentVisible('{{ $periodName }}', {{ $component->id }})" class="gradebook-color-{{ $color }}">{{ __('Max') }}</th>
                                                <th scope="col" x-show="componentVisible('{{ $periodName }}', {{ $component->id }})" class="gradebook-color-{{ $color }}">{{ __('Weighted') }}<small>{{ $displayNumber((float) $component->weight) }}%</small></th>
                                                <th scope="col" x-show="componentVisible('{{ $periodName }}', {{ $component->id }})" class="gradebook-color-{{ $color }}">{{ __('Status') }}</th>
                                            @endforeach
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody data-student-results="combined">
                                        @forelse ($students as $student)
                                            <tr data-grade-student="{{ $student->id }}">
                                                <td class="gradebook-number">{{ $students->firstItem() + $loop->index }}</td>
                                                <td class="gradebook-id">{{ $student->student_number }}</td>
                                                <th scope="row" class="gradebook-student">{{ $student->last_name }}, {{ $student->first_name }}{{ $student->trashed() ? ' ('.__('Archived').')' : '' }}</th>
                                                <td class="gradebook-value gradebook-section">{{ $classRecord->section->label() }}</td>
                                                @foreach (['midterm', 'final'] as $periodName)
                                                @php
                                                    $components = $periodsByName->get($periodName)?->gradingComponents ?? collect();
                                                    $periodGrade = $gradesByStudent[$student->id]['periods'][$periodName] ?? null;
                                                @endphp
                                                @foreach ($components as $component)
                                                    @php
                                                        $color = $loop->index % 4;
                                                        $componentResult = $periodGrade['components'][$component->id] ?? null;
                                                    @endphp
                                                    @foreach ($component->assessmentActivities as $activity)
                                                        @php
                                                            $value = $scoreMap->get($student->id.'-'.$activity->id)?->value;
                                                            $cellKey = $student->id.'-'.$activity->id;
                                                            $oldScore = old('score_cell') === $cellKey && is_scalar(old('score')) ? old('score') : $value;
                                                        @endphp
                                                        @if (auth()->user()->can('update', $classRecord))
                                                            <td x-show="componentVisible('{{ $periodName }}', {{ $component->id }}) && (viewMode === 'combined' || !hiddenActivities[{{ $activity->id }}])" class="gradebook-input-cell">
                                                                <form method="POST" action="{{ route('scores.store', [$classRecord, $student->id, $activity]) }}" class="excel-score-form" data-cell-key="{{ $cellKey }}" data-student-id="{{ $student->id }}" data-period="{{ $periodName }}" data-component="{{ $component->id }}" data-activity-id="{{ $activity->id }}" data-student="{{ $student->last_name }}, {{ $student->first_name }}" data-activity="{{ $activity->name }}">
                                                                    @csrf
                                                                    <input type="hidden" name="score_cell" value="{{ $cellKey }}">
                                                                    <span data-score-display aria-hidden="true" class="gradebook-score-display {{ $value === null ? 'bg-yellow-100' : 'bg-white' }}">{{ is_numeric($oldScore) ? $displayNumber($oldScore) : '-' }}</span>
                                                                    <input name="score" data-saved="{{ $value ?? '' }}" type="number" step="0.1" min="{{ $activity->allow_negative ? '-9999999999.9' : '0' }}" max="{{ $activity->maximum }}" value="{{ $oldScore }}" placeholder="-" aria-label="{{ $student->last_name }}, {{ $student->first_name }} - {{ $component->name }} - {{ $activity->name }}" class="gradebook-input {{ $value === null ? 'bg-yellow-100' : 'bg-white' }}">
                                                                </form>
                                                            </td>
                                                        @else
                                                            <td x-show="componentVisible('{{ $periodName }}', {{ $component->id }}) && (viewMode === 'combined' || !hiddenActivities[{{ $activity->id }}])" class="gradebook-value">{{ $displayNumber($value) }}</td>
                                                        @endif
                                                    @endforeach
                                                    <td data-component-id="{{ $component->id }}" data-result="raw" x-show="componentVisible('{{ $periodName }}', {{ $component->id }})" class="gradebook-value gradebook-total gradebook-color-{{ $color }}">{{ $displayNumber($componentResult['raw'] ?? null) }}</td>
                                                    <td data-component-id="{{ $component->id }}" data-result="maximum" x-show="componentVisible('{{ $periodName }}', {{ $component->id }})" class="gradebook-value gradebook-total gradebook-color-{{ $color }}">{{ $displayNumber($componentResult['maximum'] ?? null) }}</td>
                                                    <td data-component-id="{{ $component->id }}" data-result="weighted" x-show="componentVisible('{{ $periodName }}', {{ $component->id }})" class="gradebook-value gradebook-total gradebook-color-{{ $color }}">{{ $displayNumber($componentResult['weighted'] ?? null) }}</td>
                                                    <td data-component-id="{{ $component->id }}" data-result="exception" x-show="componentVisible('{{ $periodName }}', {{ $component->id }})" role="status" class="gradebook-status gradebook-color-{{ $color }}">{{ ($componentResult['missing'] ?? false) ? __('Missing score(s).') : '' }}</td>
                                                @endforeach
                                                <td data-grade-period="{{ $periodName }}" x-show="periodVisible('{{ $periodName }}')" class="gradebook-final gradebook-value">
                                                    <span data-result="period-grade">{{ ($periodGrade['grade'] ?? null) === null ? ($periodGrade['status'] ?? '-') : $displayNumber($periodGrade['grade']) }}</span>
                                                    <span data-result="period-exception" role="status" class="gradebook-period-status">{{ ($periodGrade['missing'] ?? false) ? __('Missing score(s).') : '' }}</span>
                                                </td>
                                                @endforeach
                                            </tr>
                                        @empty
                                            <tr><td colspan="100" class="px-3 py-6 text-center text-sm text-gray-500">{{ $search !== '' ? __('No students match your search.') : __('No students enrolled.') }}</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                </section>
                <div data-score-pagination data-next-page="{{ $students->nextPageUrl() }}"
                    x-effect="$el.querySelectorAll('a[href]').forEach(link => {
                        const url = new URL(link.href);
                        url.searchParams.set('view', viewMode);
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
            const numberFormatter = new Intl.NumberFormat('en-US', { minimumFractionDigits: 1, maximumFractionDigits: 1, useGrouping: false });
            const displayNumber = value => value === null || value === '' ? '-' : numberFormatter.format(Number(value));
            const notification = document.querySelector('[data-save-notification]');
            let notificationTimer = null;
            let queue = Promise.resolve();
            let navigating = false;

            const updateGrades = (studentId, grades) => {
                for (const [name, period] of Object.entries(grades.periods)) {
                    const row = document.querySelector(`[data-grade-student="${studentId}"]`);
                    if (!row) continue;
                    for (const [id, component] of Object.entries(period.components)) {
                        for (const field of ['raw', 'maximum', 'weighted']) {
                            row.querySelector(`[data-component-id="${id}"][data-result="${field}"]`).textContent = displayNumber(component[field]);
                        }
                        row.querySelector(`[data-component-id="${id}"][data-result="exception"]`).textContent = component.missing ? 'Missing score(s).' : '';
                    }
                    const periodCell = row.querySelector(`[data-grade-period="${name}"]`);
                    periodCell.querySelector('[data-result="period-grade"]').textContent = period.grade === null ? period.status : displayNumber(period.grade);
                    periodCell.querySelector('[data-result="period-exception"]').textContent = period.missing ? 'Missing score(s).' : '';
                }
            };

            let forms = [];

            const updateNotification = () => {
                clearTimeout(notificationTimer);
                const invalid = forms.find(state => state.input.value !== state.saved && !state.input.checkValidity());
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
                const value = state.input.value;

                if (state.pending === 0 && value === state.saved) return true;

                if (!state.input.checkValidity()) {
                    updateNotification();
                    return false;
                }

                if (state.pending > 0 && value === state.queued) {
                    return true;
                }

                const data = new FormData(state.form);
                data.set('score', value);
                state.pending++;
                state.queued = value;
                updateNotification();

                queue = queue.then(async () => {
                    let succeeded = false;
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
                        succeeded = true;
                    } catch (error) {
                        state.error = error.message || 'Please try again.';
                    } finally {
                        state.pending--;
                        if (state.pending === 0) {
                            state.queued = null;
                            const saved = state.input.value === state.saved;
                            state.input.classList.toggle('bg-yellow-100', saved && state.saved === '');
                            state.input.classList.toggle('bg-white', saved && state.saved !== '');
                            state.display.classList.toggle('bg-yellow-100', saved && state.saved === '');
                            state.display.classList.toggle('bg-white', saved && state.saved !== '');
                        }
                        updateNotification();
                        if (succeeded && !forms.some(item => item.pending > 0 || item.input.value !== item.saved)) {
                            window.dispatchEvent(new CustomEvent('score-saved', { detail: { message: notification.textContent, notification } }));
                        }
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
                        display: form.querySelector('[data-score-display]'),
                        saved: input.dataset.saved,
                        pending: 0,
                        queued: null,
                        timer: null,
                        error: ''
                    };
                    input.addEventListener('input', () => {
                        clearTimeout(state.timer);
                        state.error = '';
                        state.display.textContent = input.validity.badInput ? 'Invalid' : displayNumber(input.value);
                        updateNotification();
                        state.timer = setTimeout(() => save(state), 500);
                    });
                    input.addEventListener('change', () => save(state));
                    input.addEventListener('keydown', event => {
                        if (event.key !== 'Enter' || event.isComposing) return;
                        event.preventDefault();
                        if (navigating) return;
                        if (!save(state)) {
                            input.reportValidity();
                            return;
                        }

                        let row = form.closest('tr').nextElementSibling;
                        while (row) {
                            const nextInput = row.querySelector(`.excel-score-form[data-activity-id="${form.dataset.activityId}"]`)?.elements.score;
                            if (nextInput) {
                                nextInput.focus();
                                nextInput.select();
                                return;
                            }
                            row = row.nextElementSibling;
                        }

                        if (pagination.dataset.nextPage) {
                            loadStudents(new URL(pagination.dataset.nextPage), {
                                period: form.dataset.period,
                                activity: form.dataset.activityId,
                            });
                        }
                    });
                    form.addEventListener('submit', event => {
                        event.preventDefault();
                        save(state);
                    });
                    form.classList.add('gradebook-score-enhanced');
                    return state;
                });
            };
            initializeForms();

            const hasUnsaved = () => forms.some(state => state.pending > 0 || state.input.value !== state.saved);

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
                    const failed = forms.find(state => state.input.value !== state.saved);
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
            const studentSearchForms = Array.from(document.querySelectorAll('[data-student-search-form]'));
            const pagination = document.querySelector('[data-score-pagination]');
            const searchUrl = (form, includeSearch = true) => {
                const url = new URL(form.action);
                ['period', 'view', 'component'].forEach(name => {
                    const value = form.elements[name].value;
                    if (value) {
                        url.searchParams.set(name, value);
                    }
                });
                if (includeSearch && form.elements.search.value) {
                    url.searchParams.set('search', form.elements.search.value);
                }
                return url;
            };
            const loadStudents = async (url, focusTarget = null) => {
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
                    pagination.dataset.nextPage = nextPagination.dataset.nextPage;
                    initializeForms();
                    const search = url.searchParams.get('search') || '';
                    studentSearchForms.forEach(form => {
                        form.elements.search.value = search;
                        form.querySelector('[data-student-search-clear]').hidden = search === '';
                    });
                    navigationStatus.textContent = '';
                    if (focusTarget) {
                        const nextState = forms.find(state => state.form.dataset.period === focusTarget.period
                            && state.form.dataset.activityId === focusTarget.activity);
                        if (!nextState) throw new Error('The activity is no longer available. Reload the page to continue.');
                        await revealScore(nextState);
                        nextState.input.select();
                    }
                } catch (error) {
                    navigationStatus.textContent = error.message || 'Unable to load students. Please try again.';
                } finally {
                    forms.forEach(state => { state.input.readOnly = false; });
                    navigating = false;
                }
            };
            studentSearchForms.forEach(form => {
                form.addEventListener('submit', event => {
                    event.preventDefault();
                    loadStudents(searchUrl(form));
                });
                form.querySelector('[data-student-search-clear]').addEventListener('click', event => {
                    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                    event.preventDefault();
                    loadStudents(searchUrl(form, false));
                });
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
