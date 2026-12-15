<x-app-layout>
    <x-slot name="header" class="w-full"><h2 class="text-xl font-semibold text-gray-800">{{ __('Score change history') }}</h2></x-slot>
    <div class="py-12">
        <div class="w-full px-4 sm:px-6 lg:px-8">
            <div class="overflow-x-auto bg-white p-6 shadow-sm sm:rounded-lg">
                <a href="{{ route('scores.excel', $classRecord) }}" class="text-sm text-indigo-700 underline">{{ __('Back to score sheet') }}</a>
                <table class="mt-4 w-full text-left text-sm">
                    <thead class="border-b text-gray-600"><tr>
                        <th class="px-3 py-3">{{ __('Time') }}</th>
                        <th class="px-3 py-3">{{ __('Student') }}</th>
                        <th class="px-3 py-3">{{ __('Period / component / activity') }}</th>
                        <th class="px-3 py-3">{{ __('Previous score') }}</th>
                        <th class="px-3 py-3">{{ __('New score') }}</th>
                        <th class="px-3 py-3">{{ __('Changed by') }}</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($changes as $change)
                            <tr class="border-b">
                                <td class="px-3 py-3">{{ $change->created_at }}</td>
                                <td class="px-3 py-3">{{ $change->student_number }} - {{ $change->last_name }}, {{ $change->first_name }}</td>
                                <td class="px-3 py-3">{{ ucfirst($change->period_name) }} / {{ $change->component_name }} / {{ $change->activity_name }}</td>
                                <td class="px-3 py-3">{{ $change->old_value ?? __('Missing') }}</td>
                                <td class="px-3 py-3">{{ $change->new_value ?? __('Missing') }}</td>
                                <td class="px-3 py-3">{{ $change->user_name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-gray-500">{{ __('No score changes yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-5">{{ $changes->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
