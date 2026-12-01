<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#84776A]">Pengaturan akun</p>
            <h1 class="mt-1 font-display text-2xl font-semibold text-app-text">{{ __('Profile') }}</h1>
        </div>
    </x-slot>

    <div class="mx-auto max-w-[1400px] space-y-5 px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
            <div class="rounded-2xl border border-app-border bg-app-card p-5 shadow-sm sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            <div class="rounded-2xl border border-app-border bg-app-card p-5 shadow-sm sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.update-password-form />
                </div>
            </div>

            <div class="rounded-2xl border border-app-border bg-app-card p-5 shadow-sm sm:p-8">
                <div class="max-w-xl">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
    </div>
</x-app-layout>
