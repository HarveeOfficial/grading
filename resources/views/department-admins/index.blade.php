<x-app-layout>
    <x-slot name="header" class="w-full">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-slate-900">{{ __('Department administrators') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Manage administrator accounts and their departments.') }}</p>
            </div>
            <a href="{{ route('department-admins.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <span aria-hidden="true">+</span> {{ __('Add department administrator') }}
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

            <section aria-labelledby="administrators-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h3 id="administrators-heading" class="font-semibold text-slate-900">{{ __('Administrator directory') }}</h3>
                </div>
                <ul role="list" class="divide-y divide-slate-100">
                    @forelse ($admins as $admin)
                        <li class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="flex min-w-0 items-start gap-3">
                                <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0" /></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="break-words font-medium text-slate-900">{{ $admin->name }}</p>
                                    <p class="mt-0.5 break-all text-sm text-slate-500">{{ $admin->email }}</p>
                                    <p class="mt-2 inline-flex max-w-full break-all rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">{{ $admin->department?->name ?? __('Not assigned') }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ __('Course') }}: {{ $admin->course?->name ?? __('Not assigned') }}</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 sm:shrink-0">
                                <a href="{{ route('department-admins.edit', $admin) }}" aria-label="{{ __('Edit :name', ['name' => $admin->name]) }}" class="inline-flex rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('department-admins.destroy', $admin) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="{{ __('Delete :name', ['name' => $admin->name]) }}" class="rounded-lg px-3 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-12 text-center sm:px-6">
                            <p class="font-medium text-slate-900">{{ __('No department administrators yet') }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ __('Add an administrator to manage a department.') }}</p>
                        </li>
                    @endforelse
                </ul>
                @if ($admins->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $admins->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
