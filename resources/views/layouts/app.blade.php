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
    <body class="font-sans antialiased">
        <div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="min-h-screen bg-app-background text-app-text lg:flex">
            <livewire:layout.navigation />

            <div class="min-w-0 flex-1 lg:pl-72">
                <header class="sticky top-0 z-20 border-b border-app-border/80 bg-app-background/90 backdrop-blur">
                    <div class="mx-auto flex h-16 max-w-[1600px] items-center gap-4 px-4 sm:px-6 lg:px-10">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-app-border bg-app-card text-app-text transition hover:bg-app-sidebar lg:hidden"
                            aria-label="Buka navigasi"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                            </svg>
                        </button>

                        @if (isset($header))
                            <div class="min-w-0 flex-1">
                                {{ $header }}
                            </div>
                        @else
                            <span class="font-display text-lg font-semibold text-app-text lg:hidden">Toko Aries</span>
                            <span class="hidden flex-1 text-xs font-semibold uppercase tracking-[0.2em] text-[#84776A] lg:block">Point of Sale</span>
                        @endif
                    </div>
                </header>

                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
