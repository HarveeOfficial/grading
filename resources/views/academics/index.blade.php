<x-app-layout>
    <x-slot name="header" class="w-full">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __($definition['label']) }}</h2>
            <a href="{{ route('academics.create', $catalog) }}" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">{{ __('Add record') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="w-full px-4 sm:px-6 lg:px-8">
            <nav aria-label="{{ __('Academic catalogs') }}" class="mb-5 flex flex-wrap gap-2">
                @foreach ($catalogs as $key => $item)
                    <a href="{{ route('academics.index', $key) }}" @if ($key === $catalog) aria-current="page" @endif
                       class="rounded-md px-3 py-2 text-sm {{ $key === $catalog ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
                        {{ __($item['label']) }}
                    </a>
                @endforeach
            </nav>
            @if (session('status'))
                <p data-sweet-success role="status" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</p>
            @endif
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="GET" action="{{ route('academics.index', $catalog) }}" class="mb-5 flex flex-wrap items-end gap-3">
                        <div>
                            <x-input-label for="search" :value="__('Search')" />
                            <x-text-input id="search" name="search" type="search" class="mt-1 block w-full" :value="request('search')" maxlength="100" />
                            <x-input-error :messages="$errors->get('search')" class="mt-2" />
                        </div>
                        <x-primary-button>{{ __('Search') }}</x-primary-button>
                        <a href="{{ route('academics.index', $catalog) }}" class="text-sm text-gray-600 underline">{{ __('Clear') }}</a>
                    </form>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b text-gray-600">
                                <tr>
                                    @foreach ($definition['fields'] as $field)
                                        <th scope="col" class="px-3 py-3">{{ __($field['label']) }}</th>
                                    @endforeach
                                    @if ($catalog !== 'subjects' || ! auth()->user()->isDepartmentAdmin())
                                        <th scope="col" class="px-3 py-3">{{ __('Actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $record)
                                    <tr class="border-b">
                                        @foreach ($definition['fields'] as $name => $field)
                                            <td class="px-3 py-3">{{ isset($field['relation']) ? $record->{$field['relation']}?->name : $record->{$name} }}</td>
                                        @endforeach
                                        @if ($catalog !== 'subjects' || ! auth()->user()->isDepartmentAdmin())
                                            <td class="px-3 py-3">
                                                <div class="flex items-center gap-4">
                                                    <a href="{{ route('academics.edit', [$catalog, $record->id]) }}" class="text-indigo-700 underline">{{ __('Edit') }}</a>
                                                    <form method="POST" action="{{ route('academics.destroy', [$catalog, $record->id]) }}" data-confirm="{{ __('Delete this record?') }}" data-sweet-confirm data-confirm-button="{{ __('Delete') }}" data-cancel-button="{{ __('Cancel') }}" onsubmit="return confirm(this.dataset.confirm)">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-700 underline">{{ __('Delete') }}</button>
                                                    </form>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($definition['fields']) + (int) ($catalog !== 'subjects' || ! auth()->user()->isDepartmentAdmin()) }}" class="px-3 py-6 text-gray-500">{{ __('No records found.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-5">{{ $records->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
