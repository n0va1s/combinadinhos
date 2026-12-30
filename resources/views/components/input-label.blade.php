@props(['value'])

<label {{ $attributes->merge(['class' => 'label text-sm font-medium text-base-content pb-1']) }}>
    {{ $value ?? $slot }}
</label>
