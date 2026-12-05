<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            // Pages may pass their own title. When they do not, one is worked
            // out from the route name: "products.index" becomes "Products".
            $appName = config('app.name', 'Balsheet');
            $routeName = request()->route()?->getName() ?? '';
            $pageTitle = $title ?? ($routeName !== '' ? Str::headline(Str::before($routeName, '.')) : $appName);
        @endphp

        <title>{{ $pageTitle === $appName ? $appName : $pageTitle.' — '.$appName }}</title>

        <!-- Branding -->
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full bg-slate-100 font-sans text-slate-800 antialiased">
        {{-- A thin bar that sweeps across the top while the next page loads, so
             a slow report never looks like a dead click. --}}
        <div id="navigation-progress" aria-hidden="true"></div>

        {{-- Alpine holds the mobile drawer state for the whole page. --}}
        <div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
            {{-- Mobile drawer: only present below the lg breakpoint --}}
            <div
                x-cloak
                x-show="sidebarOpen"
                class="relative z-50 lg:hidden print:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Main navigation"
            >
                <div
                    x-show="sidebarOpen"
                    x-transition:enter="transition-opacity ease-linear duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-linear duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-slate-900/60"
                    @click="sidebarOpen = false"
                ></div>

                <div class="fixed inset-0 flex">
                    <div
                        x-show="sidebarOpen"
                        x-transition:enter="transition ease-in-out duration-200 transform"
                        x-transition:enter-start="-translate-x-full"
                        x-transition:enter-end="translate-x-0"
                        x-transition:leave="transition ease-in-out duration-200 transform"
                        x-transition:leave-start="translate-x-0"
                        x-transition:leave-end="-translate-x-full"
                        class="relative flex w-full max-w-xs flex-1"
                    >
                        <div class="flex w-full flex-col border-r border-slate-200 bg-white">
                            @include('layouts.partials.sidebar-nav')
                        </div>
                    </div>

                    {{-- Tapping the space beside the drawer closes it --}}
                    <div class="w-16 shrink-0" @click="sidebarOpen = false"></div>
                </div>
            </div>

            {{-- Desktop sidebar --}}
            <aside class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-64 lg:flex-col print:hidden">
                <div class="flex grow flex-col border-r border-slate-200 bg-white">
                    @include('layouts.partials.sidebar-nav')
                </div>
            </aside>

            <div class="lg:pl-64 print:pl-0">
                <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:gap-4 sm:px-6 lg:px-8 print:hidden">
                    <button
                        type="button"
                        class="-ml-2 rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 lg:hidden"
                        @click="sidebarOpen = true"
                    >
                        <span class="sr-only">Open navigation</span>
                        <x-icon name="menu" class="h-6 w-6" />
                    </button>

                    <div class="min-w-0 flex-1">
                        @isset($header)
                            {{ $header }}
                        @else
                            <h1 class="truncate text-base font-semibold text-slate-900">
                                {{ config('app.name', 'Balsheet') }}
                            </h1>
                        @endisset
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-semibold leading-tight text-slate-900">{{ auth()->user()->name }}</p>
                            <x-role-badge :role="auth()->user()->role" class="mt-1" />
                        </div>

                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm font-semibold text-white">
                            {{ Str::of(auth()->user()->name)->substr(0, 1)->upper() }}
                        </span>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button
                                type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                            >
                                <x-icon name="logout" class="h-4 w-4" />
                                <span class="hidden sm:inline">Log out</span>
                                <span class="sr-only sm:hidden">Log out</span>
                            </button>
                        </form>
                    </div>
                </header>

                <main class="px-4 py-6 sm:px-6 lg:px-8">
                    {{-- Flash messages sit here so every screen reports the
                         result of the action that sent the user back. --}}
                    <x-flash-message />

                    {{ $slot }}
                </main>
            </div>
        </div>

        {{-- The shared "are you sure?" dialog. Any form, link or button with a
             data-confirm attribute opens it instead of the browser's own popup. --}}
        <x-confirm-modal />

        {{-- Page specific scripts. Used by the dashboard for Chart.js. --}}
        @stack('scripts')
    </body>
</html>
