<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center rounded-lg border border-app-border bg-app-card px-4 py-2.5 text-sm font-semibold tracking-wide text-app-text shadow-sm transition hover:bg-app-background focus:outline-none focus:ring-2 focus:ring-app-primary focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
