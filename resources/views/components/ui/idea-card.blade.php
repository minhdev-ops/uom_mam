@props(['idea'])

@php
    /** @var \App\Models\Idea $idea */
    $progress = $idea->progress_status;
    $fork = $idea->fork ?? null;
@endphp

<article {{ $attributes->merge(['class' => 'group relative flex h-full min-w-0 flex-col gap-3 rounded-3xl border border-line bg-white p-5 shadow-soft transition hover:-translate-y-0.5 hover:border-coral-200 hover:shadow-pop']) }}>
    <div class="flex flex-wrap items-center gap-2">
        <x-ui.badge :color="$progress->color()">
            <span aria-hidden="true">{{ $progress->emoji() }}</span> {{ $progress->label() }}
        </x-ui.badge>

        @if ($idea->duplicate_of_id)
            <x-ui.badge color="gray">Trùng bài khác</x-ui.badge>
        @endif

        @if ($fork && $fork->parent)
            <x-ui.badge color="berry" class="max-w-full"><span class="truncate">Fork từ {{ $fork->parent->title }}</span></x-ui.badge>
        @endif

        @foreach ($idea->tags as $tag)
            <x-ui.tag-pill>{{ $tag->name }}</x-ui.tag-pill>
        @endforeach
    </div>

    <h3 class="break-words text-lg font-bold leading-snug text-ink">
        <a href="{{ $idea->url() }}" class="after:absolute after:inset-0 focus:outline-none">
            {{ $idea->title }}
        </a>
    </h3>

    <p class="break-words text-sm leading-relaxed text-ink-soft">
        {{ $idea->excerpt(160) }}
    </p>

    <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line/70 pt-3 text-xs text-ink-faint">
        <span class="inline-flex items-center gap-1.5">
            <x-ui.avatar :name="$idea->authorLabel()" size="sm" />
            <span class="font-medium text-ink-soft">{{ $idea->authorLabel() }}</span>
        </span>

        <span class="inline-flex items-center gap-1" title="Nhu cầu">🙋 {{ $idea->need_count }}</span>
        <span class="inline-flex items-center gap-1" title="Khả thi">🛠️ {{ $idea->feasible_count }}</span>
        <span class="inline-flex items-center gap-1" title="Sẵn sàng trả tiền">💳 {{ $idea->pay_count }}</span>

        <span class="inline-flex items-center gap-1" title="Bình luận">💬 {{ $idea->root_comments_count ?? $idea->comment_count }}</span>
        <span class="inline-flex items-center gap-1" title="Fork">🌿 {{ $idea->fork_count }}</span>

        @if ($idea->published_at)
            <time class="ml-auto" datetime="{{ $idea->published_at->toIso8601String() }}">
                {{ $idea->published_at->diffForHumans(short: true) }}
            </time>
        @endif
    </div>
</article>
