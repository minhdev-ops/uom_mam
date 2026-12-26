@props(['name' => '?', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'h-7 w-7 text-xs',
        'md' => 'h-9 w-9 text-sm',
        'lg' => 'h-12 w-12 text-base',
    ];
    $palette = ['bg-coral-100 text-coral-700', 'bg-sprout-100 text-sprout-700', 'bg-butter-100 text-butter-700', 'bg-sky-soft-100 text-sky-soft-700', 'bg-berry-100 text-berry-700'];
    $initial = mb_strtoupper(mb_substr(trim($name) !== '' ? trim($name) : '?', 0, 1));
    $color = $palette[(crc32($name) % count($palette))];
@endphp

<span {{ $attributes->merge(['class' => 'inline-grid shrink-0 place-items-center rounded-full font-bold '.($sizes[$size] ?? $sizes['md']).' '.$color]) }} aria-hidden="true">
    {{ $initial }}
</span>
