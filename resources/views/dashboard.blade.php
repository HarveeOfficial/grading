<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    @php
        $user = auth()->user();
        $cards = [];
        if (Gate::allows('viewAny', App\Models\ClassRecord::class)) {
            $cards[] = [__('Class records'), __('Open your classes, enter scores and view grades.'), route('class-records.index'), 'bg-indigo-600'];
        }
        if (Gate::allows('manage-students')) {
            $cards[] = [__('Students'), __('Manage students or import them from CSV.'), route('students.index'), 'bg-sky-600'];
        }
        if (Gate::allows('manage-academics')) {
            $cards[] = [__('Academics'), __('Manage academic years, subjects and sections.'), route('academics.index', 'academic-years'), 'bg-emerald-600'];
        }
        if (Gate::allows('manage-teachers')) {
            $cards[] = [__('Teachers'), __('Approve and manage teacher accounts.'), route('teachers.index'), 'bg-amber-600'];
        }
    @endphp

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl bg-gradient-to-r from-indigo-600 to-sky-500 p-8 text-white shadow-sm">
                <p class="text-sm font-medium uppercase tracking-wide text-indigo-100">
                    @if ($user->isAdministrator())
                        {{ __('Administrator') }}
                    @elseif ($user->isTeacher())
                        {{ __('Teacher') }}
                    @else
                        {{ __('Account') }}
                    @endif
                </p>
                <h3 class="mt-1 text-3xl font-bold">{{ __('Welcome back, :name', ['name' => $user->name]) }}</h3>
                <p class="mt-2 text-indigo-100">{{ __('Here is everything you can do in the grading system.') }}</p>
            </div>

            @if ($user->role === null)
                <p role="status" class="rounded-lg border border-amber-200 bg-amber-50 p-5 text-amber-800">{{ __('Your account is awaiting approval by an administrator.') }}</p>
            @elseif (! $user->isAdministrator() && ! $user->isTeacher())
                <p role="alert" class="rounded-lg border border-red-200 bg-red-50 p-5 text-red-800">{{ __('Your account does not have an assigned role. Contact an administrator.') }}</p>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($cards as [$title, $text, $url, $color])
                        <a href="{{ $url }}" class="group rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                            <span class="flex h-10 w-10 items-center justify-center rounded-lg {{ $color }} text-lg font-bold text-white" aria-hidden="true">{{ mb_substr($title, 0, 1) }}</span>
                            <h4 class="mt-4 font-semibold text-gray-900 group-hover:text-indigo-700">{{ $title }}</h4>
                            <p class="mt-1 text-sm text-gray-600">{{ $text }}</p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
