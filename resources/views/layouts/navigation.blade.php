@php
    $navigationItems = [
        ['label' => __('Dashboard'), 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard'), 'visible' => true, 'icon' => 'M3 10.5 12 3l9 7.5M5.25 9.75V21h13.5V9.75M9 21v-7.5h6V21'],
        ['label' => __('Departments'), 'url' => route('departments.index'), 'active' => request()->routeIs('departments.*'), 'visible' => Gate::allows('manage-departments'), 'icon' => 'M3 21h18M5 21V5l7-3 7 3v16M9 9h6M9 13h6'],
        ['label' => __('Department admins'), 'url' => route('department-admins.index'), 'active' => request()->routeIs('department-admins.*'), 'visible' => Gate::allows('manage-departments'), 'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0'],
        ['label' => __('Teachers'), 'url' => route('teachers.index'), 'active' => request()->routeIs('teachers.*'), 'visible' => Gate::allows('manage-teachers'), 'icon' => 'M15 19.5h6v-1.125a3.375 3.375 0 0 0-5.205-2.835M15 19.5H9m6 0v-1.125c0-1.023-.204-1.998-.573-2.888M9 19.5H3v-1.125a3.375 3.375 0 0 1 5.205-2.835M9 19.5v-1.125c0-1.023.204-1.998.573-2.888m0 0a4.5 4.5 0 0 1 4.854 0M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z'],
        ['label' => __('Academics'), 'url' => route('academics.index', auth()->user()->isDepartmentAdmin() ? 'sections' : 'academic-years'), 'active' => request()->routeIs('academics.*'), 'visible' => Gate::allows('manage-academics'), 'icon' => 'M12 6.75c-2.25-1.5-5.25-1.5-8.25-.75v12c3-.75 6-.75 8.25.75m0-12c2.25-1.5 5.25-1.5 8.25-.75v12c-3-.75-6-.75-8.25.75m0-12v12'],
        ['label' => __('Students'), 'url' => route('students.index'), 'active' => request()->routeIs('students.*'), 'visible' => Gate::allows('manage-students'), 'icon' => 'M12 14.25a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9ZM4.5 20.25a7.5 7.5 0 0 1 15 0'],
        ['label' => __('Class records'), 'url' => route('class-records.index'), 'active' => request()->routeIs('class-records.*'), 'visible' => Gate::allows('viewAny', App\Models\ClassRecord::class), 'icon' => 'M5.25 4.5h13.5v15h-13.5zM8.25 8.25h7.5m-7.5 3.75h7.5m-7.5 3.75h4.5'],
        ['label' => __('Profile'), 'url' => route('profile.edit'), 'active' => request()->routeIs('profile.*'), 'visible' => true, 'icon' => 'M12 12a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5ZM4.5 20.25a7.5 7.5 0 0 1 15 0'],
    ];
@endphp

<div class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 lg:hidden">
    <button x-ref="sidebarToggle" type="button" @click="sidebarOpen = !sidebarOpen" aria-controls="app-sidebar" :aria-expanded="sidebarOpen.toString()" aria-label="{{ __('Toggle navigation') }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    </button>
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-slate-900">
        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white"><x-application-logo class="h-5 w-5" /></span>
        <span>{{ config('app.name', 'Grading') }}</span>
    </a>
</div>

<div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false; $refs.sidebarToggle.focus()" style="display: none;" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden" aria-hidden="true"></div>

<aside id="app-sidebar" :class="{ 'hidden': !sidebarOpen, 'flex': sidebarOpen }" class="group fixed inset-y-0 left-0 z-50 hidden w-64 shrink-0 flex-col overflow-y-auto border-r border-slate-200 bg-white shadow-sm transition-all duration-200 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-20 lg:hover:w-64 lg:focus-within:w-64">
    <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-slate-100 px-4">
        <a href="{{ route('dashboard') }}" aria-label="{{ __('Dashboard') }}" class="flex min-w-0 items-center gap-3 font-bold text-slate-900">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white"><x-application-logo class="h-5 w-5" /></span>
            <span class="min-w-0 truncate text-sm lg:hidden lg:group-hover:inline lg:group-focus-within:inline">{{ config('app.name', 'Grading') }}</span>
        </a>
        <button type="button" @click="sidebarOpen = false; $refs.sidebarToggle.focus()" aria-label="{{ __('Close navigation') }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 lg:hidden">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" /></svg>
        </button>
    </div>

    <nav aria-label="{{ __('Main navigation') }}" class="flex-1 space-y-1 px-3 py-4">
        @foreach ($navigationItems as $item)
            @if ($item['visible'])
                <a href="{{ $item['url'] }}" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" @if ($item['active']) aria-current="page" @endif
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition focus:outline-none focus:ring-2 focus:ring-indigo-500 {{ $item['active'] ? 'bg-indigo-50 font-semibold text-indigo-700' : 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" /></svg>
                    <span class="whitespace-nowrap lg:hidden lg:group-hover:inline lg:group-focus-within:inline">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    <div class="space-y-2 border-t border-slate-100 p-3">
        <div class="rounded-lg bg-indigo-50 px-3 py-2 text-indigo-900 lg:hidden lg:group-hover:block lg:group-focus-within:block">
            <p class="text-xs font-semibold uppercase tracking-wide">{{ __('Current academic period') }}</p>
            @if ($currentAcademicPeriod?->year_name && $currentAcademicPeriod?->semester_name)
                <p class="mt-1 text-sm font-medium">{{ $currentAcademicPeriod->year_name }}</p>
                <p class="text-xs">{{ $currentAcademicPeriod->semester_name }}</p>
            @else
                <p class="mt-1 text-xs">{{ __('Not set by an administrator') }}</p>
            @endif
        </div>
        <div class="min-w-0 px-3 py-1 lg:hidden lg:group-hover:block lg:group-focus-within:block">
            <p class="truncate text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</p>
            <p class="truncate text-xs text-slate-500">{{ Auth::user()->email }}</p>
            @if (Auth::user()->department)
                <p class="mt-1 truncate text-xs font-medium text-indigo-600">{{ Auth::user()->department->name }}</p>
            @endif
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" aria-label="{{ __('Log Out') }}" title="{{ __('Log Out') }}" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 17v2H5V5h5v2m4 10 5-5-5-5m5 5H9" /></svg>
                <span class="lg:hidden lg:group-hover:inline lg:group-focus-within:inline">{{ __('Log Out') }}</span>
            </button>
        </form>
    </div>
</aside>
