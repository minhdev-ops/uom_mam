@props(['variant' => 'body'])

<div role="status" aria-label="Đang tải" {{ $attributes->merge(['class' => 'animate-pulse rounded-2xl bg-coral-50 '.$variant]) }}>
    <span class="sr-only">Đang tải…</span>
</div>
