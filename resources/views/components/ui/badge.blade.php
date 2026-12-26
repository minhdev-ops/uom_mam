@props(['color' => 'coral'])

@php
    $map = [
        'coral' => 'bg-coral-50 text-coral-700 ring-coral-100',
        'sprout' => 'bg-sprout-50 text-sprout-700 ring-sprout-100',
        'butter' => 'bg-butter-50 text-butter-700 ring-butter-100',
        'sky' => 'bg-sky-soft-50 text-sky-soft-700 ring-sky-soft-100',
        'berry' => 'bg-berry-50 text-berry-700 ring-berry-100',
        'red' => 'bg-red-50 text-red-700 ring-red-100',
        'gray' => 'bg-slate-100 text-slate-600 ring-slate-200',
        'amber' => 'bg-butter-50 text-butter-700 ring-butter-100',
        'emerald' => 'bg-sprout-50 text-sprout-700 ring-sprout-100',
        'success' => 'bg-sprout-50 text-sprout-700 ring-sprout-100',
        'warning' => 'bg-butter-50 text-butter-700 ring-butter-100',
        'danger' => 'bg-red-50 text-red-700 ring-red-100',
    ];
    $classes = $map[$color] ?? $map['coral'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.$classes]) }}>
    {{ $slot }}
</span>
