<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if (auth()->user()->role === null)
                        {{ __('Your account is awaiting approval by an administrator.') }}
                    @elseif (auth()->user()->isAdministrator())
                        {{ __('Administrator account') }}
                    @elseif (auth()->user()->isTeacher())
                        {{ __('Teacher account') }}
                    @else
                        {{ __('Your account does not have an assigned role. Contact an administrator.') }}
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
