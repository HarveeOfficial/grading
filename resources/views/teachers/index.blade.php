<x-app-layout>
    <x-slot name="header" class="w-full">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Teachers') }}</h2>
            <a href="{{ route('teachers.create') }}" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">{{ __('Add teacher') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="w-full px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p data-sweet-success role="status" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</p>
            @endif

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="GET" action="{{ route('teachers.index') }}" class="mb-5 flex flex-wrap items-end gap-3">
                        <div>
                            <x-input-label for="search" :value="__('Search name or email')" />
                            <x-text-input id="search" name="search" type="search" class="mt-1 block w-full" :value="request('search')" maxlength="100" />
                            <x-input-error :messages="$errors->get('search')" class="mt-2" />
                        </div>
                        <x-primary-button>{{ __('Search') }}</x-primary-button>
                        <a href="{{ route('teachers.index') }}" class="text-sm text-gray-600 underline">{{ __('Clear') }}</a>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b text-gray-600">
                                <tr>
                                    <th scope="col" class="px-3 py-3">{{ __('Name') }}</th>
                                    <th scope="col" class="px-3 py-3">{{ __('Email') }}</th>
                                    <th scope="col" class="px-3 py-3">{{ __('Status') }}</th>
                                    <th scope="col" class="px-3 py-3">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($teachers as $teacher)
                                    <tr class="border-b">
                                        <td class="px-3 py-3">{{ $teacher->name }}</td>
                                        <td class="px-3 py-3">{{ $teacher->email }}</td>
                                        <td class="px-3 py-3">{{ $teacher->isTeacher() ? __('Teacher') : __('Pending approval') }}</td>
                                        <td class="px-3 py-3">
                                            <div class="flex items-center gap-4">
                                                <a class="text-indigo-700 underline" href="{{ route('teachers.edit', $teacher) }}">{{ $teacher->isTeacher() ? __('Edit') : __('Approve') }}</a>
                                                <form method="POST" action="{{ route('teachers.destroy', $teacher) }}" data-confirm="{{ __('Delete this account?') }}" data-sweet-confirm data-confirm-button="{{ __('Delete') }}" data-cancel-button="{{ __('Cancel') }}" onsubmit="return confirm(this.dataset.confirm)">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-700 underline">{{ __('Delete') }}</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-6 text-gray-500">{{ __('No accounts found.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-5">{{ $teachers->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
