<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('Edit activity') }}</h2></x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('grading.activities.update', [$classRecord, $gradingPeriod, $gradingComponent, $assessmentActivity]) }}" class="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg">
                @csrf
                @method('PUT')
                <p class="text-sm text-gray-600">{{ $gradingPeriod->name === 'midterm' ? __('Midterm') : __('Final') }} &middot; {{ $gradingComponent->name }}</p>
                <div>
                    <x-input-label for="grading_component_id" :value="__('Component')" />
                    <select id="grading_component_id" name="grading_component_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($components as $component)
                            <option value="{{ $component->id }}" @selected(old('grading_component_id', $gradingComponent->id) == $component->id)>{{ $component->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('grading_component_id')" class="mt-2" />
                    <p class="mt-1 text-sm text-gray-600">{{ __('Moving an activity keeps its scores and history, but changes calculated grades. History will show the new component.') }}</p>
                </div>
                <div>
                    <x-input-label for="name" :value="__('Activity name')" />
                    <x-text-input id="name" name="name" :value="old('name', $assessmentActivity->name)" maxlength="100" required class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="maximum" :value="__('Maximum possible score')" />
                    <x-text-input id="maximum" name="maximum" type="number" min="0.000001" max="9999999999.999999" step="0.000001" :value="old('maximum', $assessmentActivity->maximum)" required class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('maximum')" class="mt-2" />
                    <p class="mt-1 text-sm text-gray-600">{{ __('Must be greater than zero, with up to six decimal places.') }}</p>
                </div>
                @foreach (['allow_negative' => [__('Allow negative scores'), false], 'include_in_raw' => [__('Include score in raw total'), true], 'include_in_maximum' => [__('Include maximum in maximum total'), true]] as $field => [$label, $default])
                    <div>
                        <x-input-label :for="$field" :value="$label" />
                        <select id="{{ $field }}" name="{{ $field }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @php($value = old($field, $assessmentActivity->exists ? $assessmentActivity->{$field} : $default))
                            <option value="1" @selected($value == 1)>{{ __('Yes') }}</option>
                            <option value="0" @selected($value == 0)>{{ __('No') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get($field)" class="mt-2" />
                    </div>
                @endforeach
                <p class="text-sm text-gray-600">{{ __('Normally include both the score and maximum. Change these only when the reference formula excludes one of them. Missing scores will still produce INC.') }}</p>
                <div class="flex items-center gap-4">
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                    <a href="{{ route('grading.show', $classRecord) }}" class="text-sm text-gray-600 underline">{{ __('Cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
