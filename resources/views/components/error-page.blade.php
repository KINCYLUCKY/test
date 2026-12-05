{{--
    A branded, self-contained error page. Deliberately depends on almost
    nothing - no database, no session, no authentication - so it can render
    even when something fundamental has gone wrong.
--}}
@props([
    'code' => '404',
    'title' => 'Something went wrong',
    'description' => null,
    'icon' => 'exclamation-triangle',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $code }} — {{ config('app.name', 'Balsheet') }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css'])
    </head>

    <body class="flex h-full min-h-screen items-center justify-center bg-slate-100 px-4 font-sans text-slate-800 antialiased">
        <main class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <a href="{{ url('/') }}" class="mb-6 inline-flex items-center gap-2">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-lg font-bold text-white">B</span>
                <span class="text-lg font-bold tracking-tight text-slate-900">{{ config('app.name', 'Balsheet') }}</span>
            </a>

            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <x-icon :name="$icon" class="h-7 w-7" />
            </span>

            <p class="mt-4 text-4xl font-black tracking-tight text-slate-900">{{ $code }}</p>
            <h1 class="mt-1 text-lg font-semibold text-slate-900">{{ $title }}</h1>

            @if ($description)
                <p class="mx-auto mt-2 max-w-sm text-sm text-slate-500">{{ $description }}</p>
            @endif

            <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                <a
                    href="{{ url('/') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-emerald-700"
                >
                    <x-icon name="home" class="h-4 w-4" />
                    Back to Balsheet
                </a>

                <button
                    type="button"
                    onclick="window.history.back()"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <x-icon name="arrow-uturn-left" class="h-4 w-4" />
                    Go back
                </button>
            </div>

            <p class="mt-6 text-xs text-slate-400">Prices in Kenyan Shillings (KSh)</p>
        </main>
    </body>
</html>
