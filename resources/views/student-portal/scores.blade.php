<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('My scores') }} - {{ config('app.name', 'Grading') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <header class="border-b border-slate-200 bg-white">
            <div class="flex w-full items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <div>
                    <p class="text-sm font-bold text-indigo-700">{{ config('app.name', 'Grading') }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $student->first_name }} {{ $student->last_name }} <span class="text-slate-400">&middot;</span> {{ $student->student_number }}</p>
                </div>
                <form method="POST" action="{{ route('student.logout') }}">
                    @csrf
                    <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">{{ __('Log out') }}</button>
                </form>
            </div>
        </header>
        <main class="w-full space-y-6 px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            @if (session('status'))
                <p data-sweet-success role="status" class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('My scores') }}</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('Review your scores by subject and grading period. Missing scores count as zero in calculated grades.') }}</p>
            </div>
            @php($displayNumber = fn ($number) => $number === null ? '-' : rtrim(rtrim(number_format((float) $number, 6, '.', ''), '0'), '.'))
            @forelse ($classes as $class)
                @php($record = $class['record'])
                @php($periods = $record->gradingPeriods->sortBy(fn ($period) => $period->name === 'midterm' ? 0 : 1))
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ $record->subject->code }}</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-900">{{ $record->subject->title }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $record->academicYear->name }} &middot; {{ $record->semester->name }}</p>
                        </div>
                        <div class="flex gap-6 rounded-xl bg-slate-50 px-4 py-3 text-sm sm:shrink-0">
                            <div>
                                <p class="text-xs font-medium text-slate-500">{{ __('Overall grade') }}</p>
                                <p class="mt-1 font-semibold text-slate-900">{{ $displayNumber($class['grade']['overall']['grade']) }}</p>
                            </div>
                            <div class="border-l border-slate-200 pl-6">
                                <p class="text-xs font-medium text-slate-500">{{ __('Remarks') }}</p>
                                <p class="mt-1 font-semibold text-slate-900">{{ $class['grade']['overall']['remark'] }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-4 bg-slate-50/60 p-4 sm:p-6 lg:grid-cols-2">
                        @forelse ($periods as $period)
                            @php($periodGrade = $class['grade']['periods'][$period->name])
                            @php($activities = $period->gradingComponents->flatMap(fn ($component) => $component->assessmentActivities))
                            @php($missingCount = $activities->filter(fn ($activity) => $class['scores']->get($activity->id)?->value === null)->count())
                            <section class="rounded-xl border border-slate-200 bg-white" x-data="{ activeComponent: @js($period->gradingComponents->first()?->id) }">
                                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                                    <div>
                                        <h3 class="text-base font-bold text-slate-900">{{ __(ucfirst($period->name)) }}</h3>
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ __('Grade:') }}
                                            <span class="font-semibold text-slate-900">{{ $periodGrade['grade'] === null ? $periodGrade['status'] : $displayNumber($periodGrade['grade']) }}</span>
                                        </p>
                                    </div>
                                    @if ($missingCount > 0)
                                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ trans_choice(':count missing score|:count missing scores', $missingCount, ['count' => $missingCount]) }}</span>
                                    @elseif ($activities->isNotEmpty())
                                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ __('No missing scores') }}</span>
                                    @endif
                                </div>
                                <div class="px-5 py-4">
                                    @if ($period->gradingComponents->isNotEmpty())
                                        <div role="tablist" aria-label="{{ __('Assessment components') }}" x-show="true" style="display: none;" class="flex flex-wrap gap-2 border-b border-slate-200">
                                            @foreach ($period->gradingComponents as $component)
                                                <button type="button" role="tab"
                                                    id="student-component-tab-{{ $record->id }}-{{ $period->name }}-{{ $component->id }}"
                                                    aria-controls="student-component-panel-{{ $record->id }}-{{ $period->name }}-{{ $component->id }}"
                                                    :aria-selected="activeComponent === {{ $component->id }}"
                                                    :tabindex="activeComponent === {{ $component->id }} ? 0 : -1"
                                                    @click="activeComponent = {{ $component->id }}"
                                                    @keydown.arrow-right.prevent="const tab = $el.nextElementSibling || $el.parentElement.firstElementChild; tab.click(); tab.focus()"
                                                    @keydown.arrow-left.prevent="const tab = $el.previousElementSibling || $el.parentElement.lastElementChild; tab.click(); tab.focus()"
                                                    :class="activeComponent === {{ $component->id }} ? 'border-indigo-700 text-indigo-700' : 'border-transparent text-slate-600 hover:text-slate-900'"
                                                    class="border-b-2 px-3 py-2 text-sm font-medium">{{ $component->name }}</button>
                                            @endforeach
                                        </div>
                                        @foreach ($period->gradingComponents as $component)
                                            <div id="student-component-panel-{{ $record->id }}-{{ $period->name }}-{{ $component->id }}"
                                                role="tabpanel"
                                                aria-labelledby="student-component-tab-{{ $record->id }}-{{ $period->name }}-{{ $component->id }}"
                                                x-show="activeComponent === {{ $component->id }}" class="pt-4">
                                                @if ($component->assessmentActivities->isNotEmpty())
                                                    <ul class="space-y-2">
                                                        @foreach ($component->assessmentActivities as $activity)
                                                            @php($value = $class['scores']->get($activity->id)?->value)
                                                            <li class="flex items-center justify-between gap-4 rounded-lg px-3 py-2.5 text-sm {{ $value === null ? 'bg-amber-50' : 'bg-slate-50' }}">
                                                                <span class="min-w-0 break-words text-slate-700">{{ $activity->name }}</span>
                                                                <span class="shrink-0 font-semibold {{ $value === null ? 'text-amber-800' : 'text-slate-900' }}">{{ $value === null ? __('Missing') : $displayNumber($value) }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <p class="text-sm text-slate-500">{{ __('No activities configured.') }}</p>
                                                @endif
                                            </div>
                                        @endforeach
                                    @else
                                        <p class="px-5 py-4 text-sm text-slate-500">{{ __('No components configured.') }}</p>
                                    @endif
                                </div>
                            </section>
                            @empty
                                <p class="text-sm text-slate-500">{{ __('No grading periods configured.') }}</p>
                        @endforelse
                    </div>
                </section>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center">
                    <h2 class="font-semibold text-slate-900">{{ __('No classes yet') }}</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ __('You are not enrolled in any class records.') }}</p>
                </div>
            @endforelse
        </main>
    </body>
</html>
