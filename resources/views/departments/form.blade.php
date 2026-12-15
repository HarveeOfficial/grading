<x-app-layout>
    <x-slot name="header" class="w-full">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-slate-900">{{ $department->exists ? __('Edit department') : __('Add department') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Manage the name shown throughout the workspace.') }}</p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                <h3 class="text-lg font-semibold text-slate-900">{{ __('Department details') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ __('Enter a unique name for this department.') }}</p>
                <form method="POST" action="{{ $department->exists ? route('departments.update', $department) : route('departments.store') }}" class="mt-6 space-y-5">
                    @csrf
                    @if ($department->exists)
                        @method('PUT')
                    @endif
                    <div>
                        <x-input-label for="name" :value="__('Name')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $department->name)" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div class="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-5">
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                        <a href="{{ route('departments.index') }}" class="text-sm font-medium text-slate-600 underline hover:text-slate-900">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
