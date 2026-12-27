@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'href' => null])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-2xl font-semibold transition active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60 whitespace-nowrap';
    $sizes = [
        'sm' => 'min-h-9 px-3 py-1.5 text-xs',
        'md' => 'min-h-11 px-4 py-2 text-sm',
        'lg' => 'min-h-12 px-5 py-2.5 text-base',
    ];
    $variants = [
        'primary' => 'bg-coral-600 text-white shadow-soft hover:bg-coral-700',
        'secondary' => 'border border-line bg-white text-ink hover:border-coral-200 hover:bg-coral-50',
        'ghost' => 'text-ink-soft hover:bg-coral-50 hover:text-ink',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'soft' => 'bg-coral-50 text-coral-700 hover:bg-coral-100',
        'sprout' => 'bg-sprout-500 text-white hover:bg-sprout-600',
    ];
    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
