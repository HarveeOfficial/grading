<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-sm shadow-slate-900/[0.03] backdrop-blur">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-[4.5rem] justify-between">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 font-bold text-slate-900">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm shadow-indigo-200">
                            <x-application-logo class="h-5 w-5" />
                        </span>
                        <span>
                            <span class="block text-sm font-bold leading-tight">{{ config('app.name', 'Grading') }}</span>
                            <span class="mt-0.5 hidden text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400 md:block">{{ __('Gradebook') }}</span>
                        </span>
                    </a>
                </div>

                <div class="hidden items-center gap-1 sm:ms-8 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    @can('manage-teachers')
                        <x-nav-link :href="route('teachers.index')" :active="request()->routeIs('teachers.*')">
                            {{ __('Teachers') }}
                        </x-nav-link>
                    @endcan
                    @can('manage-academics')
                        <x-nav-link :href="route('academics.index', 'academic-years')" :active="request()->routeIs('academics.*')">
                            {{ __('Academics') }}
                        </x-nav-link>
                    @endcan
                    @can('manage-students')
                        <x-nav-link :href="route('students.index')" :active="request()->routeIs('students.*')">
                            {{ __('Students') }}
                        </x-nav-link>
                    @endcan
                    @can('viewAny', App\Models\ClassRecord::class)
                        <x-nav-link :href="route('class-records.index')" :active="request()->routeIs('class-records.*')">
                            {{ __('Class records') }}
                        </x-nav-link>
                    @endcan
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-sm font-medium leading-4 text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold uppercase text-indigo-700" aria-hidden="true">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                            <span class="max-w-32 truncate">{{ Auth::user()->name }}</span>
                            <span class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" aria-label="{{ __('Toggle navigation') }}" :aria-expanded="open.toString()" class="inline-flex items-center justify-center rounded-xl p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="space-y-1 border-t border-slate-100 px-4 pb-3 pt-3">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            @can('manage-teachers')
                <x-responsive-nav-link :href="route('teachers.index')" :active="request()->routeIs('teachers.*')">
                    {{ __('Teachers') }}
                </x-responsive-nav-link>
            @endcan
            @can('manage-academics')
                <x-responsive-nav-link :href="route('academics.index', 'academic-years')" :active="request()->routeIs('academics.*')">
                    {{ __('Academics') }}
                </x-responsive-nav-link>
            @endcan
            @can('manage-students')
                <x-responsive-nav-link :href="route('students.index')" :active="request()->routeIs('students.*')">
                    {{ __('Students') }}
                </x-responsive-nav-link>
            @endcan
            @can('viewAny', App\Models\ClassRecord::class)
                <x-responsive-nav-link :href="route('class-records.index')" :active="request()->routeIs('class-records.*')">
                    {{ __('Class records') }}
                </x-responsive-nav-link>
            @endcan
        </div>

        <div class="border-t border-slate-200 px-4 pb-4 pt-4">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-sm font-bold uppercase text-indigo-700" aria-hidden="true">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                <div class="min-w-0">
                    <div class="truncate text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</div>
                    <div class="truncate text-xs text-slate-500">{{ Auth::user()->email }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
