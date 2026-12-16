<x-guest-layout>
    <div class="text-center">
        <p class="text-sm font-semibold text-indigo-600">403</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ __('Access denied') }}</h1>
        <p class="mt-3 text-sm text-slate-600">{{ __('You do not have permission to access this page.') }}</p>
        <a href="{{ url('/') }}" class="mt-6 inline-block rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
            {{ __('Return home') }}
        </a>
    </div>
</x-guest-layout>
