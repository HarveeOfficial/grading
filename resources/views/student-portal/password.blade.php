<x-guest-layout>
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Change your password') }}</h1>
    <p class="mt-2 text-sm text-slate-600">{{ __('Before viewing your scores, choose a new password different from your student ID.') }}</p>
    <form method="POST" action="{{ route('student.password.update') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="password" :value="__('New password')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autofocus autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>
        <x-primary-button>{{ __('Save password') }}</x-primary-button>
    </form>
    <form method="POST" action="{{ route('student.logout') }}" class="mt-4">
        @csrf
        <button class="text-sm text-indigo-700 underline">{{ __('Log out') }}</button>
    </form>
</x-guest-layout>
