@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-app-text']) }}>
    {{ $value ?? $slot }}
</label>
