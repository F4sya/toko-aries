<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Ruang kerja</p>
            <h1 class="mt-1 font-display text-2xl font-semibold text-app-text">{{ $title }}</h1>
        </div>
    </x-slot>

    <div class="mx-auto max-w-[1400px] px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
        <section class="flex min-h-[360px] flex-col items-center justify-center rounded-3xl border border-app-border bg-app-card px-6 py-12 text-center shadow-sm">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-app-sidebar text-app-primary">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.25V12m5 7.25V5m5 14.25v-9m5 9V8" />
                </svg>
            </span>
            <p class="mt-5 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Segera hadir</p>
            <h2 class="mt-2 font-display text-2xl font-semibold text-app-text">Laporan usaha</h2>
            <p class="mt-2 max-w-md text-sm leading-6 text-[#766B60]">
                Ringkasan penjualan dan performa usaha akan ditampilkan di halaman ini.
            </p>
            <a href="{{ route('dashboard') }}" wire:navigate class="mt-6 text-sm font-semibold text-app-primary underline-offset-4 hover:underline">
                Kembali ke dashboard
            </a>
        </section>
    </div>
</x-app-layout>
