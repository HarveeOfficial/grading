<x-app-layout>
    <x-slot name="header" class="w-full">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-slate-900">{{ __('Departments') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Organize your academic departments.') }}</p>
            </div>
            <a href="{{ route('departments.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <span aria-hidden="true">+</span> {{ __('Add department') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="w-full space-y-5 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</p>
            @endif

            <section aria-labelledby="departments-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h3 id="departments-heading" class="font-semibold text-slate-900">{{ __('Department directory') }}</h3>
                </div>
                <ul role="list" class="divide-y divide-slate-100">
                    @forelse ($departments as $department)
                        <li class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="flex min-w-0 items-center gap-3">
                                <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V5l7-3 7 3v16M9 9h6M9 13h6" /></svg>
                                </span>
                                <span class="min-w-0 break-words font-medium text-slate-900">{{ $department->name }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 sm:shrink-0">
                                <a href="{{ route('departments.edit', $department) }}" aria-label="{{ __('Edit :name', ['name' => $department->name]) }}" class="inline-flex rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('departments.destroy', $department) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="{{ __('Delete :name', ['name' => $department->name]) }}" class="rounded-lg px-3 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-12 text-center sm:px-6">
                            <p class="font-medium text-slate-900">{{ __('No departments yet') }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ __('Add a department to get started.') }}</p>
                        </li>
                    @endforelse
                </ul>
                @if ($departments->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $departments->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
