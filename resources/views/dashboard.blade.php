<x-app-layout>
    <x-slot name="header" class="w-full">
        <div class="flex items-center gap-2 text-sm font-medium text-slate-500">
            <span class="h-2 w-2 rounded-full bg-indigo-500"></span>
            {{ __('Teaching workspace') }}
        </div>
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
            $cards[] = [__('Academics'), __('Manage academic catalogs.'), route('academics.index', $user->isDepartmentAdmin() ? 'sections' : 'academic-years'), 'bg-emerald-600'];
        }
        if (Gate::allows('manage-teachers')) {
            $cards[] = [__('Teachers'), __('Approve and manage teacher accounts.'), route('teachers.index'), 'bg-amber-600'];
        }
    @endphp

    <div class="py-8 sm:py-10">
        <div class="w-full space-y-8 px-4 sm:px-6 lg:px-8">
            <section class="relative isolate overflow-hidden rounded-3xl bg-slate-950 px-6 py-8 text-white shadow-xl shadow-indigo-950/10 sm:px-10 sm:py-10">
                <div class="absolute -right-20 -top-32 -z-10 h-96 w-96 rounded-full bg-indigo-500/25 blur-3xl"></div>
                <div class="absolute -bottom-40 right-1/4 -z-10 h-72 w-72 rounded-full bg-sky-400/15 blur-3xl"></div>
                <div class="grid items-center gap-10 lg:grid-cols-[1.3fr_0.7fr]">
                    <div class="max-w-2xl">
                        <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.16em] text-indigo-100">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            @if ($user->isAdministrator())
                                {{ __('Administrator') }}
                            @elseif ($user->isDepartmentAdmin())
                                {{ __('Department administrator') }}
                            @elseif ($user->isTeacher())
                                {{ __('Teacher workspace') }}
                            @else
                                {{ __('Account') }}
                            @endif
                        </p>
                        @if ($user->department)
                            <p class="mt-3 text-sm font-medium text-indigo-200">{{ $user->department->name }}</p>
                        @endif
                        <h1 class="mt-5 text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Welcome back, :name', ['name' => $user->name]) }}</h1>
                        <p class="mt-3 max-w-xl text-sm leading-6 text-slate-300 sm:text-base">{{ __('Keep every class organized, record assessment scores, and review grades from one clear workspace.') }}</p>
                        @can('viewAny', App\Models\ClassRecord::class)
                            <a href="{{ route('class-records.index') }}" class="mt-7 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-900 shadow-sm transition hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-slate-950">
                                {{ __('Open class records') }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" /></svg>
                            </a>
                        @endcan
                    </div>
                    <div class="hidden rounded-2xl border border-white/10 bg-white/[0.06] p-5 backdrop-blur-sm sm:block">
                        <div class="flex items-center justify-between border-b border-white/10 pb-4">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-[0.14em] text-slate-400">{{ __('Your workflow') }}</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ __('From class setup to final grades') }}</p>
                            </div>
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-400/15 text-indigo-200" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M8 5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2M8 5a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2m-8 7h8m-8 4h5" /></svg>
                            </span>
                        </div>
                        <div class="mt-4 space-y-3">
                            @foreach ([__('Set up a class record'), __('Enter assessment scores'), __('Review calculated grades')] as $step)
                                <div class="flex items-center gap-3 text-sm text-slate-200">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full border border-indigo-300/30 bg-indigo-400/10 text-xs font-semibold text-indigo-200">{{ $loop->iteration }}</span>
                                    {{ $step }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            @if ($user->role === null)
                <p role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm font-medium text-amber-800">{{ __('Your account is awaiting approval by an administrator.') }}</p>
            @elseif (! $user->isAdministrator() && ! $user->isDepartmentAdmin() && ! $user->isTeacher())
                <p role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm font-medium text-red-800">{{ __('Your account does not have an assigned role. Contact an administrator.') }}</p>
            @else
                <section>
                    <div class="mb-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">{{ __('Quick access') }}</p>
                        <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900">{{ __('Your workspace') }}</h2>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($cards as [$title, $text, $url, $color])
                        <a href="{{ $url }}" class="group relative flex min-h-48 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-950/[0.06] focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <div class="flex items-center justify-between">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $color }} text-sm font-bold text-white shadow-sm" aria-hidden="true">{{ mb_substr($title, 0, 1) }}</span>
                                <svg class="h-5 w-5 text-slate-300 transition group-hover:translate-x-1 group-hover:text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" /></svg>
                            </div>
                            <h3 class="mt-5 font-semibold text-slate-900 group-hover:text-indigo-700">{{ $title }}</h3>
                            <p class="mt-1 text-sm leading-5 text-slate-500">{{ $text }}</p>
                        </a>
                    @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
