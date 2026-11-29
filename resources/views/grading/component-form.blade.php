<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ $gradingComponent->exists ? __('Edit component') : __('Add component') }}</h2></x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ $gradingComponent->exists ? route('grading.components.update', [$classRecord, $gradingPeriod, $gradingComponent]) : route('grading.components.store', [$classRecord, $gradingPeriod]) }}" class="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg">
                @csrf
                @if ($gradingComponent->exists) @method('PUT') @endif
                <p class="text-sm text-gray-600">{{ $gradingPeriod->name === 'midterm' ? __('Midterm') : __('Final') }}</p>
                <div>
                    <x-input-label for="name" :value="__('Component name')" />
                    <x-text-input id="name" name="name" :value="old('name', $gradingComponent->name)" maxlength="100" required class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="weight" :value="__('Weight (%)')" />
                    <x-text-input id="weight" name="weight" type="number" min="0" max="100" step="0.000001" :value="old('weight', $gradingComponent->weight)" required class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('weight')" class="mt-2" />
                    <p class="mt-1 text-sm text-gray-600">{{ __('Enter the percentage used by this component. Up to six decimal places are supported.') }}</p>
                </div>
                <div class="flex items-center gap-4">
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                    <a href="{{ route('grading.show', $classRecord) }}" class="text-sm text-gray-600 underline">{{ __('Cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
