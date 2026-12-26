@props(['label' => null, 'name', 'help' => null, 'required' => false])

<label for="{{ $attributes->get('id', $name) }}" class="block">
    @if ($label)
        <span class="mb-1.5 block text-sm font-semibold text-ink">
            {{ $label }}@if ($required)<span class="text-coral-500" aria-hidden="true"> *</span>@endif
        </span>
    @endif
    {{ $slot }}
    @if ($help)
        <span class="mt-1 block text-xs text-ink-faint">{{ $help }}</span>
    @endif
</label>
