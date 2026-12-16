<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Grading') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <header class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
            <a href="{{ url('/') }}" class="flex items-center gap-2 text-lg font-bold text-indigo-700">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" /></svg>
                </span>
                <span>{{ config('app.name', 'Grading') }}</span>
            </a>
            @if (Route::has('login'))
                <nav class="flex items-center gap-3 text-sm font-medium">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white shadow-sm hover:bg-indigo-500">{{ __('Dashboard') }}</a>
                    @elseif (Auth::guard('student')->check())
                        <a href="{{ route('student.scores') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white shadow-sm hover:bg-indigo-500">{{ __('My scores') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white shadow-sm hover:bg-indigo-500">{{ __('Log in') }}</a>
                        {{-- @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white shadow-sm hover:bg-indigo-500">{{ __('Register') }}</a>
                        @endif --}}
                    @endauth
                </nav>
            @endif
        </header>

        <main>
            <section class="mx-auto grid max-w-6xl items-center gap-12 px-6 py-16 lg:grid-cols-2 lg:py-24">
                <div>
                    {{-- <p class="inline-block rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ __('Class record & grading system') }}</p> --}}
                    <h1 class="mt-5 text-4xl font-bold leading-tight tracking-tight sm:text-5xl">
                        {{ __('Grade smarter,') }} <span class="text-indigo-600">{{ __('not harder.') }}</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-lg text-slate-600">
                        {{ __('Grading and Records Automation for Digital Education and Web-based Information System for Educators') }}
                    </p>
                    {{-- <div class="mt-8 flex flex-wrap gap-3">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white shadow hover:bg-indigo-500">{{ __('Go to dashboard') }}</a>
                        @elseif (Auth::guard('student')->check())
                            <a href="{{ route('student.scores') }}" class="rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white shadow hover:bg-indigo-500">{{ __('View my scores') }}</a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white shadow hover:bg-indigo-500">{{ __('Log in') }}</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-lg border border-slate-300 bg-white px-6 py-3 font-semibold text-slate-700 hover:bg-slate-100">{{ __('Create an account') }}</a>
                            @endif
                        @endauth
                    </div> --}}
                </div>

                <div class="relative" aria-hidden="true">
                    <div class="absolute -inset-4 rounded-3xl bg-gradient-to-br from-indigo-200 via-sky-100 to-transparent blur-2xl"></div>
                    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                        <div class="flex gap-2 border-b border-slate-200 bg-slate-100 px-4 py-3">
                            <span class="h-3 w-3 rounded-full bg-red-400"></span>
                            <span class="h-3 w-3 rounded-full bg-amber-400"></span>
                            <span class="h-3 w-3 rounded-full bg-green-400"></span>
                        </div>
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Student') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('Midterm') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('Final') }}</th>
                                    <th class="px-4 py-3 text-center">{{ __('Overall') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ __('Student A') }}</td>
                                    <td class="px-4 py-3 text-center">88</td>
                                    <td class="px-4 py-3 text-center">91</td>
                                    <td class="px-4 py-3 text-center font-semibold text-green-700">89.5</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ __('Student B') }}</td>
                                    <td class="px-4 py-3 text-center">76</td>
                                    <td class="px-4 py-3 text-center">79</td>
                                    <td class="px-4 py-3 text-center font-semibold text-green-700">77.5</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ __('Student C') }}</td>
                                    <td class="px-4 py-3 text-center">70</td>
                                    <td class="px-4 py-3 text-center">INC</td>
                                    <td class="px-4 py-3 text-center font-semibold text-slate-400">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="mx-auto max-w-6xl px-6 pb-20">
                <h2 class="text-center text-2xl font-bold">{{ __('Everything you need') }}</h2>
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        [__('Excel-style score sheet'), __('Type scores in a grid with Midterm and Final tabs. Everything saves automatically.')],
                        [__('Customizable grading system'), __('Set your own component percentages and base grade per subject. Midterm, Final and Overall grades are computed instantly.')],
                        [__('Student portal'), __('Students can log in to view their scores and grades. No need to print and distribute grade sheets.')],
                        [__('Secure and private'), __('All data is stored securely in the cloud. Only you and your students can access your account.')],
                    ] as [$title, $text])
                        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                            <h3 class="font-semibold text-indigo-700">{{ $title }}</h3>
                            <p class="mt-2 text-sm text-slate-600">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-200 py-6 text-center text-sm text-slate-500">
            &copy; {{ date('Y') }} {{ config('app.name', 'Grading') }} (Early Access). {{ __('All rights reserved.') }}
        </footer>
    </body>
</html>
