<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ $record->exists ? __('Edit record') : __('Add record') }}: {{ __($definition['label']) }}
        </h2>
    </x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <form method="POST" action="{{ $record->exists ? route('academics.update', [$catalog, $record->id]) : route('academics.store', $catalog) }}" class="space-y-5">
                    @csrf
                    @if ($record->exists)
                        @method('PUT')
                    @endif
                    @foreach ($definition['fields'] as $name => $field)
                        @php($oldValue = old($name, $record->{$name}))
                        @php($value = is_scalar($oldValue) ? $oldValue : '')
                        <div>
                            <x-input-label :for="$name" :value="__($field['label'])" />
                            @if ($catalog === 'sections' && $name === 'course_id' && auth()->user()->isDepartmentAdmin())
                                <p class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ $sectionCourse?->name ?? __('No course assigned. Contact an overall administrator.') }}</p>
                            @elseif ($field['type'] === 'select')
                                <select id="{{ $name }}" name="{{ $name }}" @if ($name !== 'department_id' || $catalog === 'subjects') required @endif class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">{{ __('Select an option') }}</option>
                                    @foreach ($options[$name] as $id => $label)
                                        <option value="{{ $id }}" @selected((string) $value === (string) $id)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @elseif ($field['type'] === 'number')
                                <x-text-input :id="$name" :name="$name" type="number" step="0.01" min="0.01" max="999.99" class="mt-1 block w-full" :value="$value" required />
                            @else
                                <x-text-input :id="$name" :name="$name" :type="$field['type']" class="mt-1 block w-full" :value="$value" required />
                            @endif
                            <x-input-error :messages="$errors->get($name)" class="mt-2" />
                        </div>
                    @endforeach
                    <div class="flex items-center gap-4">
                        <x-primary-button :disabled="$catalog === 'sections' && auth()->user()->isDepartmentAdmin() && ! $sectionCourse">{{ __('Save') }}</x-primary-button>
                        <a href="{{ route('academics.index', $catalog) }}" class="text-sm text-gray-600 underline">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
