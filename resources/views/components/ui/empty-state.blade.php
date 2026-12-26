@props(['icon' => '🌱', 'title' => 'Chưa có gì ở đây', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-3xl border border-dashed border-coral-200 bg-paper-2 px-6 py-12 text-center']) }}>
    <div aria-hidden="true" class="mb-3 grid h-16 w-16 place-items-center rounded-full bg-coral-50 text-3xl">{{ $icon }}</div>
    <h2 class="text-base font-bold text-ink">{{ $title }}</h2>
    @if ($description)
        <p class="mt-1 max-w-md text-sm text-ink-soft">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
