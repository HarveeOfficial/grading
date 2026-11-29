<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold text-gray-800">{{ __('Students') }}</h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('students.import') }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700">{{ __('Import students') }}</a>
                <a href="{{ route('students.create') }}" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">{{ __('Add student') }}</a>
            </div>
        </div>
    </x-slot>
    <div class="py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p role="status" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <form method="GET" action="{{ route('students.index') }}" class="mb-5 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="search" :value="__('Search name or student number')" />
                        <x-text-input id="search" name="search" type="search" class="mt-1 block w-full" :value="request('search')" maxlength="100" />
                        <x-input-error :messages="$errors->get('search')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="status" :value="__('Status')" />
                        <select id="status" name="status" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="active" @selected($status === 'active')>{{ __('Active') }}</option>
                            <option value="archived" @selected($status === 'archived')>{{ __('Archived') }}</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="section_id" :value="__('Current course, year and section')" />
                        <select id="section_id" name="section_id" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('All sections') }}</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected(request('section_id') == $section->id)>{{ $section->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-primary-button>{{ __('Search') }}</x-primary-button>
                    <a href="{{ route('students.index') }}" class="text-sm text-gray-600 underline">{{ __('Clear') }}</a>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b text-gray-600">
                            <tr>
                                <th scope="col" class="px-3 py-3">{{ __('Student number') }}</th>
                                <th scope="col" class="px-3 py-3">{{ __('Last name') }}</th>
                                <th scope="col" class="px-3 py-3">{{ __('First name') }}</th>
                                <th scope="col" class="px-3 py-3">{{ __('Middle name') }}</th>
                                <th scope="col" class="px-3 py-3">{{ __('Current course, year and section') }}</th>
                                <th scope="col" class="px-3 py-3">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $student)
                                <tr class="border-b">
                                    <td class="px-3 py-3">{{ $student->student_number }}</td>
                                    <td class="px-3 py-3">{{ $student->last_name }}</td>
                                    <td class="px-3 py-3">{{ $student->first_name }}</td>
                                    <td class="px-3 py-3">{{ $student->middle_name }}</td>
                                    <td class="px-3 py-3">{{ $student->section?->label() ?? __('Not assigned') }}</td>
                                    <td class="px-3 py-3">
                                        @if ($status === 'archived')
                                            <form method="POST" action="{{ route('students.restore', $student->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-indigo-700 underline">{{ __('Restore') }}</button>
                                            </form>
                                        @else
                                            <div class="flex items-center gap-4">
                                                <a href="{{ route('students.edit', $student) }}" class="text-indigo-700 underline">{{ __('Edit') }}</a>
                                                <form method="POST" action="{{ route('students.destroy', $student) }}" onsubmit="return confirm('{{ __('Archive this student?') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-700 underline">{{ __('Archive') }}</button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-6 text-gray-500">{{ __('No students found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-5">{{ $students->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
