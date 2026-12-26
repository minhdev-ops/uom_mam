@php
    /** @var \App\Models\Idea $node */
    $fork = $forksByChild->get($node->id);
    $children = $childrenByParent->get($node->id, collect());
@endphp
<li class="mt-3">
    <div class="rounded-2xl border border-line bg-white p-3 shadow-soft" style="margin-left: {{ min($depth * 16, 96) }}px">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <x-ui.badge :color="$node->progress_status->color()">
                {{ $node->progress_status->emoji() }} {{ $node->progress_status->label() }}
            </x-ui.badge>
            @if ($fork)
                <span class="text-berry-700">🌿 bản {{ $fork->depth ?? 1 }}</span>
            @endif
        </div>
        <a href="{{ $node->url() }}" class="mt-1 block font-semibold text-ink hover:text-coral-600">
            {{ $node->title ?? 'Ý tưởng chưa có tiêu đề' }}
        </a>
        <p class="text-xs text-ink-faint">{{ $node->author?->displayName() ?? 'Người dùng đã xóa' }}</p>
        @if ($fork && $fork->change_summary)
            <p class="mt-1 text-sm text-ink-soft">🔁 {{ $fork->change_summary }}</p>
        @endif
    </div>

    @if ($children->isNotEmpty())
        <ul>
            @foreach ($children as $child)
                @include('ideas.partials.tree-node', [
                    'node' => $child,
                    'depth' => $depth + 1,
                    'forksByChild' => $forksByChild,
                    'childrenByParent' => $childrenByParent,
                ])
            @endforeach
        </ul>
    @endif
</li>
