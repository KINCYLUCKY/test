<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Balsheet') }}</title>

        <!-- Branding -->
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-100 font-sans text-slate-900 antialiased">
        <div class="flex min-h-screen flex-col items-center pt-6 sm:justify-center sm:pt-0">
            <div class="text-center">
                <a href="/" class="inline-flex flex-col items-center gap-2">
                    <x-application-logo />
                    <span class="text-lg font-bold tracking-tight text-slate-900">
                        {{ config('app.name', 'Balsheet') }}
                    </span>
                </a>

                <p class="mt-1 text-xs text-slate-500">Inventory &amp; Sales Manager</p>
            </div>

            <div class="mt-6 w-full overflow-hidden bg-white px-6 py-6 shadow-md sm:max-w-md sm:rounded-xl">
                {{ $slot }}
            </div>

            <p class="mt-6 text-xs text-slate-500">Prices in Kenyan Shillings (KSh)</p>
        </div>
    </body>
</html>
