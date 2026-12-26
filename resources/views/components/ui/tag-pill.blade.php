@props(['color' => 'coral', 'size' => 'sm'])

@php
    $map = [
        'coral' => 'bg-coral-50 text-coral-700 hover:bg-coral-100',
        'sprout' => 'bg-sprout-50 text-sprout-700 hover:bg-sprout-100',
        'butter' => 'bg-butter-50 text-butter-700 hover:bg-butter-100',
        'sky' => 'bg-sky-soft-50 text-sky-soft-700 hover:bg-sky-soft-100',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium '.($map[$color] ?? $map['coral'])]) }}>
    {{ $slot }}
</span>
