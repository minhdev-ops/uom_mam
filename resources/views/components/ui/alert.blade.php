@props(['variant' => 'info'])

@php
    $map = [
        'info' => 'border-sky-soft-100 bg-sky-soft-50 text-sky-soft-700',
        'success' => 'border-sprout-200 bg-sprout-50 text-sprout-700',
        'error' => 'border-coral-200 bg-coral-50 text-coral-700',
        'warning' => 'border-butter-100 bg-butter-50 text-butter-700',
    ];
@endphp

<div role="alert" {{ $attributes->merge(['class' => 'rounded-2xl border px-4 py-3 text-sm '.($map[$variant] ?? $map['info'])]) }}>
    {{ $slot }}
</div>
