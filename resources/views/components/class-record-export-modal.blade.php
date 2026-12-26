@props(['records'])

<x-modal name="export-class-records" :show="$errors->has('class_record_ids') || $errors->has('class_record_ids.*')" focusable>
    <form method="POST" action="{{ route('scores.export.selected') }}" role="dialog" aria-modal="true" aria-labelledby="export-class-records-title" class="space-y-4 p-6">
        @csrf
        <h2 id="export-class-records-title" class="text-lg font-semibold text-gray-900">{{ __('Export class records') }}</h2>
        <p class="text-sm text-gray-600">{{ __('Select class records to include. Each record will appear on a separate worksheet. This list includes all classes you can view, including those outside the current filters.') }}</p>
        <x-input-error :messages="$errors->get('class_record_ids')" />
        <x-input-error :messages="collect($errors->get('class_record_ids.*'))->flatten()->all()" />
        <fieldset class="max-h-80 space-y-2 overflow-y-auto rounded-lg border border-gray-200 p-3">
            <legend class="px-1 text-sm font-medium text-gray-700">{{ __('Class records') }}</legend>
            @foreach ($records as $exportRecord)
                <label class="flex items-start gap-3 rounded p-2 hover:bg-gray-50">
                    <input type="checkbox" name="class_record_ids[]" value="{{ $exportRecord->id }}"
                        @checked(in_array($exportRecord->id, (array) old('class_record_ids', [])))
                        class="mt-1 rounded border-gray-300 text-indigo-600">
                    <span class="text-sm text-gray-800">
                        <span class="font-medium">{{ $exportRecord->subject->code }} - {{ $exportRecord->section->label() }}</span>
                        <span class="block text-gray-500">{{ $exportRecord->academicYear->name }} / {{ $exportRecord->semester->name }} - {{ $exportRecord->teacher->name }}</span>
                    </span>
                </label>
            @endforeach
        </fieldset>
        <div class="flex justify-end gap-3">
            <x-secondary-button type="button" x-on:click="$dispatch('close-modal', 'export-class-records')">{{ __('Cancel') }}</x-secondary-button>
            <x-primary-button>{{ __('Download XLSX') }}</x-primary-button>
        </div>
    </form>
</x-modal>
