@props(['rows' => 5])

<textarea {{ $attributes->merge(['class' => 'w-full rounded-2xl border border-line bg-paper-2 px-4 py-3 text-base text-ink placeholder:text-ink-faint focus:border-coral-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-coral-100']) }} rows="{{ $rows }}">{{ $slot }}</textarea>
