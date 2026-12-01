@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-app-border bg-app-card text-app-text shadow-sm placeholder:text-[#8A7E72] focus:border-app-primary focus:ring-app-primary']) }}>
