@props(['padding' => 'p-5', 'hover' => false])

<div {{ $attributes->merge(['class' => 'rounded-3xl border border-line bg-white shadow-soft '.$padding.($hover ? ' transition hover:-translate-y-0.5 hover:border-coral-200 hover:shadow-pop' : '')]) }}>
    {{ $slot }}
</div>
