<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-app-text">
        <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-app-background px-4 py-10 sm:px-6">
            <div class="pointer-events-none absolute -left-32 -top-32 h-96 w-96 rounded-full bg-app-sidebar/70 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -right-28 h-[30rem] w-[30rem] rounded-full bg-[#D9CCBD]/50 blur-3xl"></div>

            <a href="/" wire:navigate class="relative mb-8 flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-app-primary font-display text-sm font-bold tracking-wide text-white shadow-sm">
                    TA
                </span>
                <span>
                    <span class="block font-display text-xl font-semibold text-app-text">Toko Aries</span>
                    <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Point of Sale</span>
                </span>
            </a>

            <div class="relative w-full max-w-md rounded-3xl border border-app-border bg-app-card p-6 shadow-[0_24px_70px_-36px_rgba(51,44,37,0.28)] sm:p-8">
                {{ $slot }}
            </div>

            <p class="relative mt-6 text-xs tracking-wide text-[#84776A]">Kelola usaha dengan tenang dan teratur.</p>
        </div>
    </body>
</html>
