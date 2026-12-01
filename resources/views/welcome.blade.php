<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Toko Aries') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-app-text">
        <div class="relative min-h-screen overflow-hidden bg-app-background">
            <div class="pointer-events-none absolute -right-36 -top-40 h-[34rem] w-[34rem] rounded-full border border-app-border/70"></div>
            <div class="pointer-events-none absolute -right-20 -top-24 h-[25rem] w-[25rem] rounded-full border border-app-border/70"></div>

            <div class="relative mx-auto flex min-h-screen max-w-[1440px] flex-col px-5 sm:px-8 lg:px-12">
                <header class="flex items-center justify-between border-b border-app-border/80 py-5">
                    <a href="/" class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-app-primary font-display text-sm font-bold tracking-wide text-white shadow-sm">
                            TA
                        </span>
                        <span>
                            <span class="block font-display text-lg font-semibold leading-tight">Toko Aries</span>
                            <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Point of Sale</span>
                        </span>
                    </a>

                    @if (Route::has('login'))
                        <nav class="flex items-center gap-2">
                            @auth
                                <a href="{{ route('dashboard') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-app-text transition hover:bg-app-sidebar">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-app-text transition hover:bg-app-sidebar">
                                    Masuk
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="rounded-xl bg-app-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#6B513D]">
                                        Daftar
                                    </a>
                                @endif
                            @endauth
                        </nav>
                    @endif
                </header>

                <main class="grid flex-1 items-center gap-12 py-14 lg:grid-cols-[1.05fr_0.95fr] lg:gap-20 lg:py-20">
                    <section class="max-w-2xl">
                        <p class="inline-flex items-center gap-2 rounded-full border border-app-border bg-white/70 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-app-primary">
                            <span class="h-1.5 w-1.5 rounded-full bg-app-primary"></span>
                            Sistem kasir Toko Aries
                        </p>
                        <h1 class="mt-6 font-display text-4xl font-semibold leading-[1.12] text-app-text sm:text-5xl lg:text-6xl">
                            Kelola usaha dengan lebih
                            <span class="text-app-primary">tenang.</span>
                        </h1>
                        <p class="mt-6 max-w-xl text-base leading-7 text-[#6E6256]">
                            Satu ruang kerja untuk mengatur katalog, memproses transaksi, dan menjaga operasional toko tetap tertata.
                        </p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-xl bg-app-primary px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#6B513D]">
                                    Buka dashboard <span aria-hidden="true">→</span>
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl bg-app-primary px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#6B513D]">
                                    Masuk ke aplikasi <span aria-hidden="true">→</span>
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="rounded-xl border border-app-border bg-white px-5 py-3 text-sm font-semibold text-app-text transition hover:bg-app-sidebar">
                                        Buat akun
                                    </a>
                                @endif
                            @endauth
                        </div>
                    </section>

                    <section class="relative mx-auto w-full max-w-lg">
                        <div class="absolute -inset-4 rounded-[2rem] bg-[#E8E2D8]/70 blur-2xl"></div>
                        <div class="relative rounded-3xl border border-app-border bg-app-card p-6 shadow-[0_30px_90px_-42px_rgba(51,44,37,0.35)] sm:p-8">
                            <div class="flex items-start justify-between gap-4 border-b border-app-border pb-5">
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Toko Aries</p>
                                    <h2 class="mt-2 font-display text-2xl font-semibold text-app-text">Operasional harian</h2>
                                </div>
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-app-sidebar text-app-primary">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 9.25h16l-1.5-4.5h-13L4 9.25Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 9.5v9a1.75 1.75 0 0 0 1.75 1.75h10.5A1.75 1.75 0 0 0 19 18.5v-9M9 20v-5.5h6V20" />
                                    </svg>
                                </span>
                            </div>

                            <div class="mt-5 space-y-3">
                                <div class="flex items-center gap-4 rounded-2xl bg-app-background p-4">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-app-primary shadow-sm">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m12 3.75 8.25 4.5v7.5L12 20.25l-8.25-4.5v-7.5L12 3.75Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m3.9 8.4 8.1 4.35 8.1-4.35M12 12.75v7.2" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-app-text">Produk dan stok</p>
                                        <p class="mt-0.5 text-xs text-[#766B60]">Katalog tersusun, stok terpantau.</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 rounded-2xl bg-app-background p-4">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-app-primary shadow-sm">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.75h16v12.5H4zM8 9.5h8M8 13h5" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-app-text">Transaksi kasir</p>
                                        <p class="mt-0.5 text-xs text-[#766B60]">Alur pembayaran yang praktis.</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 rounded-2xl bg-app-background p-4">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-app-primary shadow-sm">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.25V12m5 7.25V5m5 14.25v-9m5 9V8" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-app-text">Laporan usaha</p>
                                        <p class="mt-0.5 text-xs text-[#766B60]">Informasi penting dalam satu tempat.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </main>

                <footer class="flex flex-col gap-2 border-t border-app-border/80 py-5 text-xs text-[#84776A] sm:flex-row sm:items-center sm:justify-between">
                    <span>© {{ now()->year }} Toko Aries</span>
                    <span>Pengelolaan toko, lebih tertata.</span>
                </footer>
            </div>
        </div>
    </body>
</html>
