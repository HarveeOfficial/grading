<section>
    <header>
        <h2 class="text-lg font-semibold text-slate-900">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm leading-6 text-slate-500">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-8 space-y-6">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current Password')" />
            <div class="relative" x-data="{ visible: false }">
                <x-text-input id="update_password_current_password" name="current_password" type="password" x-bind:type="visible ? 'text' : 'password'" class="mt-1 block w-full pr-20" autocomplete="current-password" required />
                <button type="button" x-show="true" style="display: none" @click="visible = !visible" :aria-pressed="visible" aria-controls="update_password_current_password" aria-label="{{ __('Toggle current password visibility') }}" class="absolute inset-y-0 right-0 px-3 text-sm font-medium text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span x-show="!visible">{{ __('Show') }}</span><span x-show="visible" style="display: none">{{ __('Hide') }}</span>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <fieldset class="space-y-5 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
            <legend class="px-1 text-sm font-semibold text-slate-700">{{ __('Choose a new password') }}</legend>

            <div>
                <x-input-label for="update_password_password" :value="__('New Password')" />
                <div class="relative" x-data="{ visible: false }">
                    <x-text-input id="update_password_password" name="password" type="password" x-bind:type="visible ? 'text' : 'password'" class="mt-1 block w-full pr-20" autocomplete="new-password" required />
                    <button type="button" x-show="true" style="display: none" @click="visible = !visible" :aria-pressed="visible" aria-controls="update_password_password" aria-label="{{ __('Toggle new password visibility') }}" class="absolute inset-y-0 right-0 px-3 text-sm font-medium text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <span x-show="!visible">{{ __('Show') }}</span><span x-show="visible" style="display: none">{{ __('Hide') }}</span>
                    </button>
                </div>
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
                <div class="relative" x-data="{ visible: false }">
                    <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" x-bind:type="visible ? 'text' : 'password'" class="mt-1 block w-full pr-20" autocomplete="new-password" required />
                    <button type="button" x-show="true" style="display: none" @click="visible = !visible" :aria-pressed="visible" aria-controls="update_password_password_confirmation" aria-label="{{ __('Toggle confirmation password visibility') }}" class="absolute inset-y-0 right-0 px-3 text-sm font-medium text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <span x-show="!visible">{{ __('Show') }}</span><span x-show="visible" style="display: none">{{ __('Hide') }}</span>
                    </button>
                </div>
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
            </div>
        </fieldset>

        <div class="flex items-center gap-4 border-t border-slate-200 pt-5">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            <span class="mt-1 text-sm text-slate-500">{{ __('Note: Please ensure your new password is strong and unique, also consider using a password manager to store your passwords.') }}</span>

            @if (session('status') === 'password-updated')
                <p data-sweet-success role="status" class="text-sm text-slate-500">{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
