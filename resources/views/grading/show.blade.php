<x-app-layout>
    <x-slot name="header" class="w-full"><h2 class="text-xl font-semibold text-gray-800">{{ __('Grading configuration') }}: {{ $classRecord->subject->code }}</h2></x-slot>
    @php
        $displayPercentage = fn ($value) => rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');
    @endphp
    <div class="py-12">
        <div class="w-full space-y-5 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p data-sweet-success role="status" class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</p>
            @endif
            <div class="space-y-3 bg-white p-6 shadow-sm sm:rounded-lg">
                <a href="{{ route('class-records.show', $classRecord) }}" class="text-sm text-indigo-700 underline">{{ __('Back to class record') }}</a>
                <p class="text-sm text-gray-700">{{ __('This configuration belongs only to this class. Changes affect calculated grades.') }}</p>
                @can('update', $classRecord)
                    @cannot('updateGrading', $classRecord)
                        <p role="status" class="text-sm text-amber-700">{{ __('Grading configuration is locked while students from another department remain enrolled.') }}</p>
                    @endcannot
                @endcan
                <a href="{{ route('scores.excel', $classRecord) }}" class="text-sm text-indigo-700 underline">{{ __('Open score sheet') }}</a>
                @unless ($classRecord->gradingTemplate)
                    @can('updateGrading', $classRecord)
                        <form method="POST" action="{{ route('grading.store', $classRecord) }}">
                            @csrf
                            <x-primary-button>{{ __('Set up midterm and final periods') }}</x-primary-button>
                        </form>
                    @else
                        <p class="text-sm text-gray-600">{{ __('No grading configuration has been set up.') }}</p>
                    @endcan
                @endunless
            </div>
            @if ($classRecord->gradingTemplate)
                @can('updateGrading', $classRecord)
                    <template id="grading-component-form">
                        <form class="space-y-4 text-left">
                            @csrf
                            <p data-component-period class="text-sm text-gray-600"></p>
                            <div>
                                <x-input-label for="component-modal-name" :value="__('Component name')" />
                                <x-text-input id="component-modal-name" name="name" maxlength="100" required class="mt-1 block w-full" />
                            </div>
                            <div>
                                <x-input-label for="component-modal-weight" :value="__('Weight (%)')" />
                                <x-text-input id="component-modal-weight" name="weight" type="number" min="0" max="100" step="1" required class="mt-1 block w-full" />
                                <p class="mt-1 text-sm text-gray-600">{{ __('Enter a whole-number percentage from 0 to 100.') }}</p>
                            </div>
                        </form>
                    </template>
                @endcan
                <section class="space-y-3 bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="text-lg font-semibold">{{ __('Grading base') }}</h3>
                    <p class="text-sm text-gray-600">{{ __('Both periods use: sum of weighted components divided by 2, plus the base. The recommended base is 50. Use a whole-number base from 0 to 100. Bases above 50 may produce grades above 100.') }}</p>
                    <p class="text-sm text-gray-600">{{ __('Configure component percentages below for each period. Changes apply only to this class.') }}</p>
                    @can('updateGrading', $classRecord)
                        <form method="POST" action="{{ route('grading.update', $classRecord) }}" class="flex flex-wrap items-end gap-3">
                            @csrf @method('PUT')
                            <div>
                                <x-input-label for="base_grade" :value="__('Base')" />
                                @php
                                    $baseValue = old('base_grade', $displayPercentage($classRecord->gradingTemplate->base_grade));
                                @endphp
                                <x-text-input id="base_grade" name="base_grade" type="number" min="0" max="100" step="1" :value="is_scalar($baseValue) ? $baseValue : ''" required class="mt-1 block w-32" />
                                <x-input-error :messages="$errors->get('base_grade')" class="mt-2" />
                            </div>
                            <x-primary-button>{{ __('Save base') }}</x-primary-button>
                        </form>
                    @else
                        <p class="text-sm text-gray-700">{{ __('Base:') }} {{ $displayPercentage($classRecord->gradingTemplate->base_grade) }}</p>
                    @endcan
                </section>
                @foreach ($classRecord->gradingTemplate->periods->sortBy(fn ($period) => $period->name === 'midterm' ? 0 : 1) as $period)
                    <section class="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                        @can('updateGrading', $classRecord)
                            <template id="grading-activity-form-{{ $period->id }}">
                                <form class="space-y-4 text-left">
                                    @csrf
                                    <p data-component-period class="text-sm text-gray-600"></p>
                                    <div>
                                        <x-input-label for="activity-modal-component" :value="__('Component')" />
                                        <select id="activity-modal-component" name="grading_component_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @foreach ($period->gradingComponents as $destination)
                                                <option value="{{ $destination->id }}">{{ $destination->name }}</option>
                                            @endforeach
                                        </select>
                                        <p class="mt-1 text-sm text-gray-600">{{ __('Moving an activity keeps its scores and history, but changes calculated grades. History will show the new component.') }}</p>
                                    </div>
                                    <div>
                                        <x-input-label for="activity-modal-name" :value="__('Activity name')" />
                                        <x-text-input id="activity-modal-name" name="name" maxlength="100" required class="mt-1 block w-full" />
                                    </div>
                                    <div>
                                        <x-input-label for="activity-modal-maximum" :value="__('Maximum possible score')" />
                                        <x-text-input id="activity-modal-maximum" name="maximum" type="number" min="0.000001" max="9999999999.999999" step="0.000001" required class="mt-1 block w-full" />
                                        <p class="mt-1 text-sm text-gray-600">{{ __('Must be greater than zero, with up to six decimal places.') }}</p>
                                    </div>
                                    @foreach (['allow_negative' => __('Allow negative scores'), 'include_in_raw' => __('Include score in raw total'), 'include_in_maximum' => __('Include maximum in maximum total')] as $field => $label)
                                        <div>
                                            <x-input-label :for="'activity-modal-'.$field" :value="$label" />
                                            <select id="activity-modal-{{ $field }}" name="{{ $field }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                <option value="1">{{ __('Yes') }}</option>
                                                <option value="0">{{ __('No') }}</option>
                                            </select>
                                        </div>
                                    @endforeach
                                    <p class="text-sm text-gray-600">{{ __('Normally include both the score and maximum. Change these only when the reference formula excludes one of them. Missing scores will still produce INC.') }}</p>
                                </form>
                            </template>
                        @endcan
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 class="text-lg font-semibold">{{ $period->name === 'midterm' ? __('Midterm') : __('Final') }}</h3>
                            @can('updateGrading', $classRecord)
                                <a class="text-sm text-indigo-700 underline" href="{{ route('grading.components.create', [$classRecord, $period]) }}" data-component-modal data-action="{{ route('grading.components.store', [$classRecord, $period]) }}" data-period="{{ $period->name === 'midterm' ? __('Midterm') : __('Final') }}" data-title="{{ __('Add component') }}" data-save="{{ __('Save') }}" data-cancel="{{ __('Cancel') }}" data-error="{{ __('Unable to save the component. Please try again.') }}">{{ __('Add component') }}</a>
                            @endcan
                        </div>
                        <p class="text-sm text-gray-600">{{ __('Total component weight:') }} {{ $displayPercentage($period->gradingComponents->sum('weight')) }}%</p>
                        @forelse ($period->gradingComponents as $component)
                            @php
                                $activityCount = $component->assessmentActivities->count();
                                $scoreCount = $component->assessmentActivities->sum('scores_count');
                                $componentConfirmation = __('Permanently delete component ":name" (:period)?', [
                                    'name' => $component->name,
                                    'period' => __($period->name === 'midterm' ? 'Midterm' : 'Final'),
                                ])."\n\n"
                                    .trans_choice('{0} No activities.|{1} :count activity will be deleted.|[2,*] :count activities will be deleted.', $activityCount, ['count' => $activityCount])."\n"
                                    .trans_choice('{0} No score records.|{1} :count score record and its history will be deleted.|[2,*] :count score records and their history will be deleted.', $scoreCount, ['count' => $scoreCount])."\n\n"
                                    .__('This cannot be undone. Counts reflect when this page was loaded.');
                            @endphp
                            <div class="rounded-md border border-gray-200 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h4 class="font-semibold">{{ $component->name }}</h4>
                                        <p class="text-sm text-gray-600">{{ __('Weight:') }} {{ $displayPercentage($component->weight) }}% &middot; {{ __('Activities:') }} {{ $component->assessmentActivities->count() }}</p>
                                    </div>
                                    @can('updateGrading', $classRecord)
                                        <div class="flex flex-wrap gap-3 text-sm">
                                            <a class="text-indigo-700 underline" href="{{ route('grading.components.edit', [$classRecord, $period, $component]) }}" data-component-modal data-action="{{ route('grading.components.update', [$classRecord, $period, $component]) }}" data-method="PUT" data-name="{{ $component->name }}" data-weight="{{ $displayPercentage($component->weight) }}" data-period="{{ $period->name === 'midterm' ? __('Midterm') : __('Final') }}" data-title="{{ __('Edit component') }}" data-save="{{ __('Save') }}" data-cancel="{{ __('Cancel') }}" data-error="{{ __('Unable to save the component. Please try again.') }}">{{ __('Edit component') }}</a>
                                            <form method="POST" action="{{ route('grading.components.destroy', [$classRecord, $period, $component]) }}" data-confirm="{{ $componentConfirmation }}" data-sweet-confirm data-confirm-button="{{ __('Delete') }}" data-cancel-button="{{ __('Cancel') }}" onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf @method('DELETE')
                                                <button class="text-red-700 underline" type="submit">{{ __('Delete') }}</button>
                                            </form>
                                        </div>
                                    @endcan
                                </div>
                                <div class="mt-4 overflow-x-auto">
                                    <table class="w-full text-left text-sm">
                                        <thead class="border-b text-gray-600"><tr>
                                            <th class="px-2 py-2">{{ __('Activity') }}</th>
                                            <th class="px-2 py-2">{{ __('Maximum') }}</th>
                                            <th class="px-2 py-2">{{ __('Raw total') }}</th>
                                            <th class="px-2 py-2">{{ __('Maximum total') }}</th>
                                            <th class="px-2 py-2">{{ __('Negative scores') }}</th>
                                            @can('updateGrading', $classRecord)<th class="px-2 py-2">{{ __('Actions') }}</th>@endcan
                                        </tr></thead>
                                        <tbody>
                                            @forelse ($component->assessmentActivities as $activity)
                                                @php
                                                    $activityConfirmation = __('Permanently delete activity ":name" in component ":component" (:period)?', [
                                                        'name' => $activity->name,
                                                        'component' => $component->name,
                                                        'period' => __($period->name === 'midterm' ? 'Midterm' : 'Final'),
                                                    ])."\n\n"
                                                        .trans_choice('{0} No score records.|{1} :count score record and its history will be deleted.|[2,*] :count score records and their history will be deleted.', $activity->scores_count, ['count' => $activity->scores_count])."\n\n"
                                                        .__('This cannot be undone. Counts reflect when this page was loaded.');
                                                @endphp
                                                <tr class="border-b">
                                                    <td class="px-2 py-2">{{ $activity->name }}</td>
                                                    <td class="px-2 py-2">{{ $activity->maximum }}</td>
                                                    <td class="px-2 py-2">{{ $activity->include_in_raw ? __('Included') : __('Excluded') }}</td>
                                                    <td class="px-2 py-2">{{ $activity->include_in_maximum ? __('Included') : __('Excluded') }}</td>
                                                    <td class="px-2 py-2">{{ $activity->allow_negative ? __('Allowed') : __('Not allowed') }}</td>
                                                    @can('updateGrading', $classRecord)
                                                        <td class="px-2 py-2">
                                                            <div class="flex gap-3">
                                                                <a class="text-indigo-700 underline" href="{{ route('grading.activities.edit', [$classRecord, $period, $component, $activity]) }}" data-component-modal data-template="grading-activity-form-{{ $period->id }}" data-action="{{ route('grading.activities.update', [$classRecord, $period, $component, $activity]) }}" data-method="PUT" data-name="{{ $activity->name }}" data-maximum="{{ $activity->maximum }}" data-grading-component-id="{{ $component->id }}" data-allow-negative="{{ (int) $activity->allow_negative }}" data-include-in-raw="{{ (int) $activity->include_in_raw }}" data-include-in-maximum="{{ (int) $activity->include_in_maximum }}" data-period="{{ $period->name === 'midterm' ? __('Midterm') : __('Final') }}" data-title="{{ __('Edit activity') }}" data-save="{{ __('Save') }}" data-cancel="{{ __('Cancel') }}" data-error="{{ __('Unable to save the activity. Please try again.') }}">{{ __('Edit / move') }}</a>
                                                                <form method="POST" action="{{ route('grading.activities.destroy', [$classRecord, $period, $component, $activity]) }}" data-confirm="{{ $activityConfirmation }}" data-sweet-confirm data-confirm-button="{{ __('Delete') }}" data-cancel-button="{{ __('Cancel') }}" onsubmit="return confirm(this.dataset.confirm)">
                                                                    @csrf @method('DELETE')
                                                                    <button class="text-red-700 underline" type="submit">{{ __('Delete') }}</button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    @endcan
                                                </tr>
                                            @empty
                                                <tr><td colspan="6" class="px-2 py-4 text-gray-500">{{ __('No activities yet; this component cannot produce a grade.') }}</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                @if ($component->assessmentActivities->isNotEmpty() && ! $component->assessmentActivities->contains('include_in_maximum', true))
                                    <p class="mt-3 text-sm text-red-700">{{ __('Include at least one activity in the maximum total before calculating grades.') }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('No components yet; this period cannot produce a grade.') }}</p>
                        @endforelse
                    </section>
                @endforeach
            @endif
        </div>
    </div>
</x-app-layout>
