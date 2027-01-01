@extends('layouts.app')

@section('title', 'Ý tưởng của tôi — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-3xl">
        <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-sprout-700">🌱 Vườn của tôi</p>
                <h1 class="mt-1 text-2xl font-bold text-ink">Ý tưởng của tôi</h1>
                <p class="mt-1 text-sm text-ink-soft">Bài nháp, bài đang chờ duyệt và bài đã xuất bản — tất cả ở một chỗ.</p>
            </div>
            <x-ui.button :href="route('ideas.create')" variant="primary" size="md">💡 Đăng ý tưởng mới</x-ui.button>
        </header>

        <nav aria-label="Trạng thái" class="mb-4 flex flex-wrap gap-2 text-xs">
            <span class="inline-flex min-h-9 items-center rounded-full bg-paper-2 px-3 font-medium text-ink-soft">📝 Nháp · {{ $counts->get('draft', 0) }}</span>
            <span class="inline-flex min-h-9 items-center rounded-full bg-butter-50 px-3 font-medium text-butter-700">⏳ Chờ duyệt · {{ $counts->get('pending', 0) }}</span>
            <span class="inline-flex min-h-9 items-center rounded-full bg-sprout-50 px-3 font-medium text-sprout-700">✅ Đã xuất bản · {{ $counts->get('published', 0) }}</span>
            @if (($counts->get('hidden', 0)) > 0)
                <span class="inline-flex min-h-9 items-center rounded-full bg-coral-50 px-3 font-medium text-coral-700">🙈 Đang ẩn · {{ $counts->get('hidden', 0) }}</span>
            @endif
        </nav>

        @forelse ($ideas as $idea)
            @php
                $state = $idea->state;
                $isFork = $idea->fork !== null;
                $rejectReason = $state === \App\Enums\IdeaState::Draft ? ($rejectReasons[$idea->id] ?? null) : null;
                $editUrl = $isFork ? route('forks.edit', $idea) : route('ideas.edit', $idea);
            @endphp
            <article class="mb-3 rounded-3xl border border-line bg-white p-4 shadow-soft sm:p-5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <x-ui.badge :color="$state->color()">{{ $state->label() }}</x-ui.badge>
                    @if ($isFork)
                        <x-ui.badge color="berry">🌿 Bản Fork</x-ui.badge>
                    @endif
                    @foreach ($idea->tags as $tag)
                        <x-ui.tag-pill>{{ $tag->name }}</x-ui.tag-pill>
                    @endforeach
                    <span class="ml-auto text-ink-faint">cập nhật {{ $idea->updated_at?->diffForHumans(short: true) }}</span>
                </div>

                <h2 class="mt-2 break-words text-base font-bold text-ink">
                    @if ($state === \App\Enums\IdeaState::Draft || $state === \App\Enums\IdeaState::Pending)
                        {{ $idea->title ?: 'Ý tưởng chưa có tiêu đề' }}
                    @else
                        <a class="hover:text-coral-600" href="{{ $idea->url() }}">{{ $idea->title }}</a>
                    @endif
                </h2>

                @if ($rejectReason)
                    <p class="mt-2 rounded-2xl bg-butter-50 px-3 py-2 text-xs text-butter-700">
                        📝 Bị trả về để sửa: {{ $rejectReason }}
                    </p>
                @endif

                @if ($state === \App\Enums\IdeaState::Pending)
                    <p class="mt-2 text-xs text-ink-faint">Đang chờ kiểm duyệt viên duyệt — bạn chưa sửa được trong lúc chờ.</p>
                @endif

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @if ($state === \App\Enums\IdeaState::Draft)
                        <x-ui.button :href="$editUrl" variant="primary" size="sm">✏️ Viết tiếp / Gửi duyệt</x-ui.button>
                    @elseif ($state === \App\Enums\IdeaState::Published)
                        <x-ui.button :href="$idea->url()" variant="secondary" size="sm">Xem bài</x-ui.button>
                        <x-ui.button :href="route('ideas.edit', $idea)" variant="ghost" size="sm">✏️ Sửa</x-ui.button>
                    @elseif ($state === \App\Enums\IdeaState::Hidden)
                        <x-ui.button :href="$idea->url()" variant="secondary" size="sm">Xem bài</x-ui.button>
                    @endif
                </div>
            </article>
        @empty
            <x-ui.empty-state icon="🌾" title="Bạn chưa có ý tưởng nào" description="Gieo hạt đầu tiên đi — viết thô cũng được, nháp chỉ mình bạn thấy.">
                <x-ui.button :href="route('ideas.create')" variant="primary">💡 Đăng ý tưởng đầu tiên</x-ui.button>
            </x-ui.empty-state>
        @endforelse
    </div>
@endsection
