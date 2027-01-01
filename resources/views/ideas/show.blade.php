@extends('layouts.app')

@php
    /** @var \App\Models\Idea $idea */
    $user = auth()->user();
    $isOwner = $user !== null && $user->id === $idea->author_id;
    $progress = $idea->progress_status;
    $canFork = $user !== null && $user->canWrite() && $idea->state === \App\Enums\IdeaState::Published && ! $isOwner;
    $canEdit = $user !== null && $user->id === $idea->author_id && $user->canWrite();
@endphp

@section('title', $idea->title.' — Ươm')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $idea->problem), 155))
@section('canonical', $idea->url())

@if ($idea->duplicate_of_id || in_array($idea->state, [\App\Enums\IdeaState::Hidden, \App\Enums\IdeaState::Draft, \App\Enums\IdeaState::Pending], true))
    @section('noindex', '1')
@endif

@push('head')
    @if ($idea->state === \App\Enums\IdeaState::Published)
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'DiscussionForumPosting',
                'headline' => $idea->title,
                'articleBody' => $idea->problem,
                'datePublished' => $idea->published_at?->toIso8601String(),
                'author' => ['@type' => 'Person', 'name' => $idea->authorLabel()],
                'interactionStatistic' => [
                    ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/LikeAction', 'userInteractionCount' => $idea->need_count + $idea->feasible_count + $idea->pay_count],
                    ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/CommentAction', 'userInteractionCount' => $idea->comment_count],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
        </script>
    @endif
@endpush

@section('content')
    @if ($idea->state === \App\Enums\IdeaState::Hidden)
        <x-ui.alert variant="warning" class="mb-5">
            Bài này đang bị ẩn khỏi feed sau khi bị báo cáo và đang chờ kiểm duyệt viên xem xét.
        </x-ui.alert>
    @endif

    @if ($idea->state === \App\Enums\IdeaState::Pending)
        <x-ui.alert variant="warning" class="mb-5">
            ⏳ <strong>Bài đang chờ kiểm duyệt viên duyệt</strong> — chưa hiện trên Ươm và chưa sửa được. Bạn sẽ thấy lý do ở trang sửa nếu bài bị trả về.
        </x-ui.alert>
    @endif

    @if ($fork && $fork->parent)
        <nav aria-label="Tổ tiên" class="mb-4 rounded-2xl border border-berry-100 bg-berry-50 px-4 py-3 text-sm text-berry-700">
            <p>
                🌿 Phát triển từ
                <a class="uom-link font-semibold" href="{{ $fork->parent->url() }}">{{ $fork->parent->title }}</a>
                của <span class="font-medium">{{ $fork->parent->is_anonymous ? 'Ẩn danh' : '@'.($fork->parent->author?->username ?? 'an-danh') }}</span>,
                bản {{ $fork->sourceRevision?->version ?? 1 }}
            </p>
            @if ($ancestors->count() > 1)
                <p class="mt-1 text-xs opacity-80">
                    Gốc:
                    @foreach ($ancestors->reverse() as $ancestor)
                        <a class="uom-link" href="{{ $ancestor->url() }}">{{ $ancestor->title }}</a>@if (! $loop->last) → @endif
                    @endforeach
                </p>
            @endif
            @if ($parentUpdated)
                <p class="mt-2 text-xs">
                    ⚠️ Bài cha đã cập nhật sau khi bạn chép bản này —
                    <a class="uom-link font-semibold" href="{{ $fork->parent->url() }}">xem bài cha để so sánh</a>.
                </p>
            @endif
        </nav>
    @endif

    @if ($idea->duplicate_of)
        <x-ui.alert variant="info" class="mb-5">
            Bài này được kiểm duyệt viên gắn là trùng với
            <a class="uom-link font-semibold" href="{{ $idea->duplicate_of->url() }}">{{ $idea->duplicate_of->title }}</a>.
            Phiếu, bình luận và Fork của bài vẫn được giữ nguyên.
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <article class="min-w-0 space-y-5">
            <header class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge :color="$progress->color()">
                        <span aria-hidden="true">{{ $progress->emoji() }}</span> {{ $progress->label() }}
                    </x-ui.badge>
                    @foreach ($idea->tags as $tag)
                        <x-ui.tag-pill>{{ $tag->name }}</x-ui.tag-pill>
                    @endforeach
                    @if ($fork)
                        <x-ui.badge color="berry">🌿 Fork</x-ui.badge>
                    @endif
                </div>

                <h1 class="mt-3 text-2xl font-bold leading-snug text-ink sm:text-3xl">{{ $idea->title }}</h1>

                <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-ink-faint">
                    @if ($idea->state === \App\Enums\IdeaState::Pending)
                        <x-ui.badge color="warning">⏳ Chờ duyệt</x-ui.badge>
                    @endif
                    <span class="inline-flex items-center gap-2">
                        <x-ui.avatar :name="$idea->authorLabel()" size="sm" />
                        <span class="font-medium text-ink-soft">{{ $idea->authorLabel() }}</span>
                        @unless ($idea->is_anonymous)
                            @if ($idea->author?->username)
                                <span>{{ '@'.$idea->author->username }}</span>
                            @endif
                        @endunless
                    </span>
                    @unless ($idea->is_anonymous)
                        @if (filled($idea->author?->bio))
                            <span class="min-w-0 truncate text-xs text-ink-faint" title="{{ $idea->author->bio }}">“{{ $idea->author->bio }}”</span>
                        @endif
                    @endunless
                    @if ($idea->published_at && $idea->state === \App\Enums\IdeaState::Published)
                        <time datetime="{{ $idea->published_at->toIso8601String() }}">đăng {{ $idea->published_at->diffForHumans() }}</time>
                    @endif
                </div>

                @if ($canEdit && $idea->state !== \App\Enums\IdeaState::Pending)
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-ui.button :href="$idea->fork ? route('forks.edit', $idea) : route('ideas.edit', $idea)" variant="secondary" size="sm">✏️ Sửa</x-ui.button>
                        <form method="POST" action="{{ route('ideas.destroy', $idea) }}" onsubmit="return confirm('Gỡ bài này khỏi Ươm? Cây Fork vẫn được giữ nguyên.')">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="ghost" size="sm" class="text-coral-700">Gỡ bài</x-ui.button>
                        </form>
                    </div>
                @endif
            </header>

            <section class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
                <h2 class="mb-2 flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-coral-700">
                    <span aria-hidden="true">🧩</span> Vấn đề
                </h2>
                <div class="uom-prose text-base text-ink">{{ $idea->problem }}</div>
            </section>

            <section class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
                <h2 class="mb-2 flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-sprout-700">
                    <span aria-hidden="true">✨</span> Giải pháp
                </h2>
                <div class="uom-prose text-base text-ink">{{ $idea->solution }}</div>
            </section>

            <section class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
                <h2 class="mb-2 flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-sky-soft-700">
                    <span aria-hidden="true">🎯</span> Đối tượng hưởng lợi
                </h2>
                <div class="uom-prose text-base text-ink">{{ $idea->audience }}</div>

                @if ($idea->product_url)
                    <div class="mt-4 rounded-2xl bg-sprout-50 p-3 text-sm text-sprout-700">
                        🎉 Đã ra sản phẩm:
                        <a href="{{ $idea->product_url }}" target="_blank" rel="ugc nofollow noopener" class="uom-link font-semibold break-all">{{ $idea->product_url }}</a>
                    </div>
                @endif
            </section>

            @if ($idea->content_version > 1)
                <p class="rounded-2xl bg-paper-2 px-4 py-2 text-xs text-ink-faint">
                    📌 Bài đã được sửa {{ $idea->content_version - 1 }} lần sau khi xuất bản.
                </p>
            @endif

            @if ($isOwner && $idea->state === \App\Enums\IdeaState::Published)
                <section class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6" aria-label="Đổi tiến độ">
                    <h2 class="text-sm font-bold text-ink">Tiến độ của bạn</h2>
                    <p class="mt-1 text-xs text-ink-faint">Chọn trạng thái mới. Chỉ chủ bài mới đổi được tiến độ.</p>

                    <form method="POST" action="{{ route('ideas.progress', $idea) }}" class="mt-3 space-y-3">
                        @csrf
                        @method('PATCH')
                        <div class="grid gap-2 sm:grid-cols-3">
                            @foreach (\App\Enums\ProgressStatus::cases() as $target)
                                @continue($target === $progress)
                                @php $allowed = $progress->canMoveTo($target, $user->isStaff()); @endphp
                                <button type="submit" name="progress_status" value="{{ $target->value }}" @disabled(! $allowed)
                                        class="flex min-h-12 items-center gap-2 rounded-2xl border border-line bg-paper-2 px-3 py-2 text-left text-sm font-medium text-ink-soft transition hover:border-coral-200 hover:bg-coral-50 disabled:cursor-not-allowed disabled:opacity-50">
                                    <span aria-hidden="true">{{ $target->emoji() }}</span>
                                    <span>{{ $target->label() }}</span>
                                </button>
                            @endforeach
                        </div>
                        <x-ui.field label="Link sản phẩm (bắt buộc khi chọn “Đã ra sản phẩm”)" name="product_url">
                            <x-ui.input id="product_url" name="product_url" type="url" :value="old('product_url', $idea->product_url)" placeholder="https://…" maxlength="500" />
                        </x-ui.field>
                        @error('progress_status')
                            <p class="text-xs text-coral-700">{{ $message }}</p>
                        @enderror
                    </form>
                </section>
            @endif

            <section class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
                <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-ink">
                    <span aria-hidden="true">🌿</span> Phát triển tiếp ý tưởng này
                </h2>
                <p class="text-xs leading-relaxed text-ink-faint">
                    Bản Fork là một ý tưởng đầy đủ, có phiếu và bình luận riêng, ghi nguồn từ bài này.
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($canFork)
                        <form method="POST" action="{{ route('ideas.forks.store', $idea) }}">
                            @csrf
                            <x-ui.button type="submit" variant="sprout" size="md">🌱 Phát triển tiếp (Fork)</x-ui.button>
                        </form>
                    @elseif ($user === null)
                        <x-ui.button :href="route('login')" variant="sprout" size="md">Đăng nhập để Fork</x-ui.button>
                    @elseif ($isOwner)
                        <span class="text-xs text-ink-faint">Đây là bài của bạn — người khác bấm “Phát triển tiếp” để tạo bản Fork.</span>
                    @else
                        <span class="text-xs text-ink-faint">Chỉ Fork được bài đã xuất bản của người khác.</span>
                    @endif
                </div>

                @if ($directForks->isNotEmpty())
                    <div class="mt-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-faint">Các nhánh phát triển tiếp ({{ $idea->fork_count }})</h3>
                        <ul class="mt-2 space-y-1.5 text-sm">
                            @foreach ($directForks as $directFork)
                                @if ($directFork->child)
                                    <li>
                                        <a class="uom-link" href="{{ $directFork->child->url() }}">{{ $directFork->child->title }}</a>
                                        <span class="text-xs text-ink-faint">— {{ $directFork->child->authorLabel() }}</span>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <a href="{{ route('ideas.tree', $idea->public_id.'-'.($idea->slug ?: 'y-tuong')) }}" class="uom-link text-sm">🌳 Xem toàn bộ cây Fork</a>
                    @auth
                        <details class="text-sm">
                            <summary class="cursor-pointer text-ink-soft">🚩 Báo cáo bài này</summary>
                            <form method="POST" action="{{ route('reports.store') }}" class="mt-2 space-y-2 rounded-2xl bg-paper-2 p-3">
                                @csrf
                                <input type="hidden" name="idea_id" value="{{ $idea->id }}">
                                <select name="reason" required aria-label="Lý do báo cáo" class="w-full rounded-xl border border-line bg-white px-3 py-2 text-sm">
                                    <option value="">Chọn lý do…</option>
                                    <option value="Spam">Spam</option>
                                    <option value="Nội dung xúc phạm">Nội dung xúc phạm</option>
                                    <option value="Sai chủ đề">Sai chủ đề</option>
                                    <option value="Khác">Khác</option>
                                </select>
                                <textarea name="note" aria-label="Ghi chú thêm khi báo cáo" rows="2" maxlength="1000" placeholder="Ghi chú thêm (không bắt buộc)" class="w-full rounded-xl border border-line bg-white px-3 py-2 text-sm"></textarea>
                                <x-ui.button type="submit" variant="secondary" size="sm">Gửi báo cáo</x-ui.button>
                            </form>
                        </details>
                    @endauth
                </div>
            </section>

            @include('ideas.partials.comments', ['idea' => $idea, 'comments' => $comments, 'typeFilter' => $typeFilter])
        </article>

        <aside class="min-w-0 space-y-4 lg:sticky lg:top-20 lg:self-start">
            @include('ideas.partials.votes', ['idea' => $idea, 'userVotes' => $userVotes])

            <div class="rounded-3xl border border-line bg-white p-4 shadow-soft">
                <h2 class="text-xs font-bold uppercase tracking-wide text-ink-faint">Tóm tắt</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex items-center justify-between"><dt class="text-ink-soft">🙋 Nhu cầu cao</dt><dd class="font-bold text-ink">{{ $idea->need_count }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-ink-soft">🛠️ Khả thi</dt><dd class="font-bold text-ink">{{ $idea->feasible_count }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-ink-soft">💳 Sẵn sàng trả tiền</dt><dd class="font-bold text-ink">{{ $idea->pay_count }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-ink-soft">💬 Bình luận</dt><dd class="font-bold text-ink">{{ $idea->comment_count }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-ink-soft">🌿 Fork</dt><dd class="font-bold text-ink">{{ $idea->fork_count }}</dd></div>
                </dl>
            </div>
        </aside>
    </div>
@endsection
