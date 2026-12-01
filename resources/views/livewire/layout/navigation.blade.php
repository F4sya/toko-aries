<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div>
    <div
        x-cloak
        x-show="sidebarOpen"
        x-transition.opacity
        class="fixed inset-0 z-30 bg-app-text/40 lg:hidden"
        @click="sidebarOpen = false"
        aria-hidden="true"
    ></div>

    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-app-border bg-app-sidebar px-5 py-6 transition-transform duration-300 lg:translate-x-0"
        aria-label="Navigasi utama"
    >
        <div class="flex items-center gap-3 px-2">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-app-primary font-display text-sm font-bold tracking-wide text-white shadow-sm">
                TA
            </span>
            <div>
                <p class="font-display text-lg font-semibold leading-tight text-app-text">Toko Aries</p>
                <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Point of Sale</p>
            </div>
        </div>

        <nav class="mt-10 flex-1">
            <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Menu utama</p>
            <div class="mt-3 space-y-1.5">
                <a
                    href="{{ route('dashboard') }}"
                    wire:navigate
                    @click="sidebarOpen = false"
                    @class([
                        'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-app-card text-app-primary shadow-sm' => request()->routeIs('dashboard'),
                        'text-[#5F554B] hover:bg-white/60 hover:text-app-text' => ! request()->routeIs('dashboard'),
                    ])
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" />
                        <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" />
                        <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" />
                        <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
                    </svg>
                    Dashboard
                </a>

                @role('admin')
                    <a
                        href="{{ route('products.index') }}"
                        wire:navigate
                        @click="sidebarOpen = false"
                        @class([
                            'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            'bg-app-card text-app-primary shadow-sm' => request()->routeIs('products.*'),
                            'text-[#5F554B] hover:bg-white/60 hover:text-app-text' => ! request()->routeIs('products.*'),
                        ])
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m12 3.75 8.25 4.5v7.5L12 20.25l-8.25-4.5v-7.5L12 3.75Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3.9 8.4 8.1 4.35 8.1-4.35M12 12.75v7.2" />
                        </svg>
                        Produk
                    </a>

                    <a
                        href="{{ route('categories.index') }}"
                        wire:navigate
                        @click="sidebarOpen = false"
                        @class([
                            'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            'bg-app-card text-app-primary shadow-sm' => request()->routeIs('categories.*'),
                            'text-[#5F554B] hover:bg-white/60 hover:text-app-text' => ! request()->routeIs('categories.*'),
                        ])
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h6l1.5 1.5h9v9a2 2 0 0 1-2 2h-12a2 2 0 0 1-2-2v-10.5Z" />
                        </svg>
                        Kategori
                    </a>
                @endrole

                <a
                    href="{{ route('cashier.index') }}"
                    wire:navigate
                    @click="sidebarOpen = false"
                    @class([
                        'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-app-card text-app-primary shadow-sm' => request()->routeIs('cashier.*'),
                        'text-[#5F554B] hover:bg-white/60 hover:text-app-text' => ! request()->routeIs('cashier.*'),
                    ])
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 9.25h16l-1.5-4.5h-13L4 9.25Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 9.5v9a1.75 1.75 0 0 0 1.75 1.75h10.5A1.75 1.75 0 0 0 19 18.5v-9M9 20v-5.5h6V20" />
                    </svg>
                    Kasir
                </a>

                @role('admin')
                    <a
                        href="{{ route('reports.index') }}"
                        wire:navigate
                        @click="sidebarOpen = false"
                        @class([
                            'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            'bg-app-card text-app-primary shadow-sm' => request()->routeIs('reports.*'),
                            'text-[#5F554B] hover:bg-white/60 hover:text-app-text' => ! request()->routeIs('reports.*'),
                        ])
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.25V12m5 7.25V5m5 14.25v-9m5 9V8" />
                        </svg>
                        Laporan
                    </a>
                @endrole
            </div>
        </nav>

        <div class="border-t border-app-border pt-5">
            <div class="flex items-center gap-3 px-2">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-sm font-semibold text-app-primary">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-app-text">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-[#766B60]">{{ auth()->user()->email }}</p>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <a
                    href="{{ route('profile') }}"
                    wire:navigate
                    @click="sidebarOpen = false"
                    class="rounded-lg px-3 py-2 text-center text-xs font-semibold text-app-text transition hover:bg-white/60"
                >
                    Profil
                </a>
                <button
                    wire:click="logout"
                    type="button"
                    class="rounded-lg px-3 py-2 text-center text-xs font-semibold text-app-primary transition hover:bg-white/60"
                >
                    Keluar
                </button>
            </div>
        </div>
    </aside>
</div>
