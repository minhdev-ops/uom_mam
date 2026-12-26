@extends('layouts.app')

@php
    /** @var \App\Models\Idea $idea */
    /** @var \Illuminate\Support\Collection $nodes */
    $nodeIds = $nodes->pluck('id')->all();
    $forksByChild = \App\Models\IdeaFork::query()
        ->whereIn('child_idea_id', $nodeIds)
        ->get()
        ->keyBy('child_idea_id');

    $childrenByParent = $nodes->groupBy(fn ($node) => $forksByChild->get($node->id)?->parent_idea_id ?? 0);
    $topNodes = $nodes->filter(fn ($node) => ! $forksByChild->has($node->id) || ! $nodeIds ? false : ! $nodes->contains('id', $forksByChild->get($node->id)?->parent_idea_id));
@endphp

@section('title', 'Cây Fork — '.($root->title ?? 'Ươm'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <header class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-sprout-700">🌳 Cây phát triển</p>
            <h1 class="mt-1 text-2xl font-bold text-ink">{{ $root->title }}</h1>
            <p class="mt-1 text-sm text-ink-soft">
                {{ $nodes->count() }} nút trong cây (tối đa {{ config('uom.max_tree_nodes') }} nút).
                <a class="uom-link" href="{{ $idea->url() }}">← Về ý tưởng đang xem</a>
            </p>
        </header>

        @if ($nodes->count() <= 1)
            <x-ui.empty-state icon="🌱" title="Cây mới có một hạt giống" description="Chưa có ai Fork bài này. Hãy là người phát triển tiếp nó.">
                <x-ui.button :href="$root->url()" variant="primary">Xem ý tưởng gốc</x-ui.button>
            </x-ui.empty-state>
        @else
            <ul class="space-y-1">
                @foreach ($topNodes as $node)
                    @include('ideas.partials.tree-node', [
                        'node' => $node,
                        'depth' => 0,
                        'forksByChild' => $forksByChild,
                        'childrenByParent' => $childrenByParent,
                    ])
                @endforeach
            </ul>
        @endif
    </div>
@endsection
