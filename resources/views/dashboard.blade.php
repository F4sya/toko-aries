<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Ringkasan operasional</p>
            <h1 class="mt-1 font-display text-2xl font-semibold text-app-text">Dashboard</h1>
        </div>
    </x-slot>

    <div class="mx-auto max-w-[1400px] space-y-8 px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
        <section class="relative overflow-hidden rounded-3xl bg-app-primary px-6 py-8 text-white shadow-sm sm:px-9 sm:py-10">
            <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full border border-white/10"></div>
            <div class="pointer-events-none absolute -right-2 -top-10 h-48 w-48 rounded-full border border-white/10"></div>
            <div class="relative max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-white/70">Selamat datang kembali</p>
                <h2 class="mt-3 font-display text-3xl font-semibold leading-tight sm:text-4xl">
                    {{ auth()->user()->name }}
                </h2>
                <p class="mt-3 max-w-xl text-sm leading-6 text-white/80">
                    Kelola produk, pantau aktivitas, dan layani pelanggan dari satu tempat.
                </p>
                <a
                    href="{{ route('cashier.index') }}"
                    wire:navigate
                    class="mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-app-primary transition hover:bg-app-background"
                >
                    Buka kasir
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </section>

        <section>
            <div class="mb-4">
                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Akses cepat</p>
                <h2 class="mt-1 font-display text-xl font-semibold text-app-text">Ruang kerja</h2>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @role('admin')
                    <a href="{{ route('products.index') }}" wire:navigate class="group rounded-2xl border border-app-border bg-app-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-app-sidebar text-app-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3.75 8.25 4.5v7.5L12 20.25l-8.25-4.5v-7.5L12 3.75Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m3.9 8.4 8.1 4.35 8.1-4.35M12 12.75v7.2"/></svg>
                        </span>
                        <h3 class="mt-4 font-semibold text-app-text">Produk</h3>
                        <p class="mt-1 text-sm text-[#766B60]">Kelola katalog dan stok.</p>
                    </a>
                    <a href="{{ route('categories.index') }}" wire:navigate class="group rounded-2xl border border-app-border bg-app-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-app-sidebar text-app-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h6l1.5 1.5h9v9a2 2 0 0 1-2 2h-12a2 2 0 0 1-2-2v-10.5Z"/></svg>
                        </span>
                        <h3 class="mt-4 font-semibold text-app-text">Kategori</h3>
                        <p class="mt-1 text-sm text-[#766B60]">Atur kelompok produk.</p>
                    </a>
                    <a href="{{ route('reports.index') }}" wire:navigate class="group rounded-2xl border border-app-border bg-app-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-app-sidebar text-app-primary">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.25V12m5 7.25V5m5 14.25v-9m5 9V8"/></svg>
                        </span>
                        <h3 class="mt-4 font-semibold text-app-text">Laporan</h3>
                        <p class="mt-1 text-sm text-[#766B60]">Tinjau ringkasan usaha.</p>
                    </a>
                @endrole
                <a href="{{ route('cashier.index') }}" wire:navigate class="group rounded-2xl border border-app-border bg-app-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-app-sidebar text-app-primary">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 9.25h16l-1.5-4.5h-13L4 9.25Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 9.5v9a1.75 1.75 0 0 0 1.75 1.75h10.5A1.75 1.75 0 0 0 19 18.5v-9M9 20v-5.5h6V20"/></svg>
                    </span>
                    <h3 class="mt-4 font-semibold text-app-text">Kasir</h3>
                    <p class="mt-1 text-sm text-[#766B60]">Mulai transaksi pelanggan.</p>
                </a>
            </div>
        </section>
    </div>
</x-app-layout>
