@props(['idea', 'comments', 'typeFilter' => 'all'])

@php
    /** @var \App\Models\Idea $idea */
    $user = auth()->user();
    $canComment = $user !== null && $user->canWrite() && ! $idea->comments_locked;
    $isIdeaOwner = $user !== null && $user->id === $idea->author_id;
@endphp

<section id="binh-luan" class="mt-6 rounded-3xl border border-line bg-white p-4 shadow-soft sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-base font-bold text-ink">Phản biện &amp; góp ý <span class="text-ink-faint">({{ $idea->comment_count }})</span></h2>

        <nav aria-label="Lọc bình luận" class="flex flex-wrap gap-1.5 text-xs">
            @foreach (['all' => 'Tất cả', 'suggestion' => '💡 Góp ý', 'flaw' => '🕳️ Lỗ hổng'] as $key => $label)
                @php
                    $params = $key === 'all' ? [] : ['type' => $key];
                @endphp
                <a href="{{ route('ideas.show', $idea->public_id.'-'.$idea->slug) }}{{ $key === 'all' ? '#binh-luan' : '?type='.$key.'#binh-luan' }}"
                   class="inline-flex min-h-9 items-center rounded-full px-3 py-1 font-medium {{ $typeFilter === $key ? 'bg-ink text-white' : 'bg-paper-2 text-ink-soft hover:bg-coral-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    @if ($idea->comments_locked)
        <x-ui.alert variant="warning" class="mt-4">Bình luận đã bị khoá bởi kiểm duyệt viên.</x-ui.alert>
    @elseif ($canComment)
        <form method="POST" action="{{ route('comments.store', $idea) }}" class="mt-4 space-y-3 rounded-2xl bg-paper-2 p-4">
            @csrf
            <input type="hidden" name="client_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

            <fieldset>
                <legend class="mb-2 block text-sm font-semibold text-ink">Loại bình luận <span class="text-coral-500">*</span></legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (\App\Enums\CommentType::cases() as $type)
                        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-2xl border border-line bg-white px-3 py-2 text-sm hover:border-coral-200">
                            <input type="radio" name="type" value="{{ $type->value }}" class="h-4 w-4 text-coral-500 focus:ring-coral-200" @checked(old('type') === $type->value) required>
                            <span><span aria-hidden="true">{{ $type->emoji() }}</span> {{ $type->label() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('type')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </fieldset>

            <x-ui.textarea name="body" aria-label="Nội dung bình luận" rows="3" required minlength="10" maxlength="2000" placeholder="Nói rõ bạn thấy gì và nên sửa thế nào…">{{ old('body') }}</x-ui.textarea>
            @error('body')
                <span class="block text-xs text-coral-700">{{ $message }}</span>
            @enderror

            <div class="flex items-center justify-between gap-3">
                <span class="text-xs text-ink-faint">Từ 10 đến 2.000 ký tự.</span>
                <x-ui.button type="submit" variant="primary">Gửi bình luận</x-ui.button>
            </div>
        </form>
    @elseif ($user === null)
        <p class="mt-4 rounded-2xl bg-paper-2 px-4 py-3 text-sm text-ink-soft">
            <a href="{{ route('login') }}" class="uom-link">Đăng nhập</a> để góp ý hoặc chỉ ra lỗ hổng của ý tưởng này.
        </p>
    @elseif (! $user->hasVerifiedEmail())
        <p class="mt-4 rounded-2xl bg-butter-50 px-4 py-3 text-sm text-butter-700">
            Bạn cần <a href="{{ route('verification.notice') }}" class="uom-link">xác minh email</a> trước khi bình luận.
        </p>
    @endif

    <ol class="mt-5 space-y-4">
        @forelse ($comments as $comment)
            @php
                $visibleReplies = $comment->replies->whereNull('hidden_at');
            @endphp
            <li>
                <article class="rounded-2xl border border-line/80 bg-paper-2/60 p-4">
                    <header class="flex flex-wrap items-center gap-2 text-sm">
                        <x-ui.avatar :name="$comment->user?->name ?? 'Ẩn danh'" size="sm" />
                        <span class="font-semibold text-ink">{{ $comment->user?->displayName() ?? 'Người dùng đã xóa' }}</span>

                        @if ($comment->type)
                            <x-ui.badge :color="$comment->type->value === 'flaw' ? 'coral' : 'butter'">
                                {{ $comment->type->emoji() }} {{ $comment->type->label() }}
                            </x-ui.badge>
                        @endif

                        @if ($comment->resolved_at)
                            <x-ui.badge color="sprout">✓ Đã xử lý</x-ui.badge>
                        @endif

                        <time class="ml-auto text-xs text-ink-faint" datetime="{{ $comment->created_at?->toIso8601String() }}">
                            {{ $comment->created_at?->diffForHumans(short: true) }}
                        </time>
                    </header>

                    <div class="mt-2 text-sm leading-relaxed text-ink-soft uom-prose">
                        @if ($comment->deleted_at)
                            <em class="text-ink-faint">Bình luận đã xóa</em>
                        @else
                            {{ $comment->body }}
                        @endif
                    </div>

                    @if ($comment->edited_at && ! $comment->deleted_at)
                        <p class="mt-1 text-xs text-ink-faint">đã sửa</p>
                    @endif

                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                        @auth
                            @if ($comment->user_id !== $user->id && ! $comment->deleted_at)
                                <details>
                                    <summary class="cursor-pointer text-ink-faint">🚩 Báo cáo</summary>
                                    <form method="POST" action="{{ route('reports.store') }}" class="mt-2 space-y-2 rounded-xl bg-paper-2 p-2">
                                        @csrf
                                        <input type="hidden" name="comment_id" value="{{ $comment->id }}">
                                        <select name="reason" required aria-label="Lý do báo cáo bình luận" class="w-full rounded-lg border border-line bg-white px-2 py-1.5 text-xs">
                                            <option value="">Lý do…</option>
                                            <option value="Spam">Spam</option>
                                            <option value="Nội dung xúc phạm">Nội dung xúc phạm</option>
                                            <option value="Người khác phạm">Người khác phạm</option>
                                            <option value="Khác">Khác</option>
                                        </select>
                                        <x-ui.button type="submit" variant="secondary" size="sm">Gửi báo cáo</x-ui.button>
                                    </form>
                                </details>
                            @endif
                        @endauth
                        @if ($canComment && ! $comment->deleted_at)
                            <details>
                                <summary class="cursor-pointer text-coral-700">Trả lời</summary>
                                <form method="POST" action="{{ route('comments.store', $idea) }}" class="mt-2 space-y-2">
                                    @csrf
                                    <input type="hidden" name="parent_id" value="{{ $comment->parent_id ?? $comment->id }}">
                                    <input type="hidden" name="client_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                    <x-ui.textarea name="body" aria-label="Nội dung trả lời" rows="2" required minlength="10" maxlength="2000" placeholder="Trả lời {{ '@'.$comment->user?->username }}…"></x-ui.textarea>
                                    <x-ui.button type="submit" variant="secondary" size="sm">Gửi trả lời</x-ui.button>
                                </form>
                            </details>
                        @endif

                        @if ($isIdeaOwner && $comment->type?->value === 'flaw' && ! $comment->deleted_at)
                            <form method="POST" action="{{ route('comments.resolve', $comment) }}">
                                @csrf
                                <button type="submit" class="min-h-9 text-coral-700 hover:underline">
                                    {{ $comment->resolved_at ? 'Bỏ đánh dấu đã xử lý' : 'Đánh dấu đã xử lý' }}
                                </button>
                            </form>
                        @endif

                        @if ($user !== null && $comment->user_id === $user->id && ! $comment->deleted_at)
                            <details>
                                <summary class="cursor-pointer text-ink-soft">Sửa</summary>
                                <form method="POST" action="{{ route('comments.update', $comment) }}" class="mt-2 space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.textarea name="body" aria-label="Sửa nội dung bình luận" rows="2" required minlength="10" maxlength="2000">{{ $comment->body }}</x-ui.textarea>
                                    <x-ui.button type="submit" variant="secondary" size="sm">Lưu</x-ui.button>
                                </form>
                            </details>

                            <form method="POST" action="{{ route('comments.destroy', $comment) }}" onsubmit="return confirm('Xoá bình luận này?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-9 text-ink-faint hover:text-coral-700">Xoá</button>
                            </form>
                        @endif
                    </div>
                </article>

                @if ($visibleReplies->isNotEmpty())
                    <ol class="mt-3 space-y-3 border-l-2 border-coral-100 pl-4">
                        @foreach ($visibleReplies as $reply)
                            <li>
                                <article class="rounded-2xl bg-paper-2/40 p-3">
                                    <header class="flex flex-wrap items-center gap-2 text-xs">
                                        <x-ui.avatar :name="$reply->user?->name ?? 'Ẩn danh'" size="sm" />
                                        <span class="font-semibold text-ink">{{ $reply->user?->displayName() ?? 'Người dùng đã xóa' }}</span>
                                        <time class="ml-auto text-ink-faint" datetime="{{ $reply->created_at?->toIso8601String() }}">{{ $reply->created_at?->diffForHumans(short: true) }}</time>
                                    </header>
                                    @if ($user !== null && $reply->user_id === $user->id && ! $reply->deleted_at)
                                        <details class="mt-1">
                                            <summary class="cursor-pointer text-xs text-ink-faint">Sửa / xoá</summary>
                                            <form method="POST" action="{{ route('comments.update', $reply) }}" class="mt-2 space-y-2">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.textarea name="body" aria-label="Sửa nội dung trả lời" rows="2" required minlength="10" maxlength="2000">{{ $reply->body }}</x-ui.textarea>
                                                <div class="flex flex-wrap gap-2">
                                                    <x-ui.button type="submit" variant="secondary" size="sm">Lưu</x-ui.button>
                                                </div>
                                            </form>
                                            <form method="POST" action="{{ route('comments.destroy', $reply) }}" class="mt-1" onsubmit="return confirm('Xoá trả lời này?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-ink-faint hover:text-coral-700">Xoá trả lời</button>
                                            </form>
                                        </details>
                                    @endif
                                    @auth
                                        @if ($reply->user_id !== $user->id)
                                            <details class="mt-1 text-xs">
                                                <summary class="cursor-pointer text-ink-faint">🚩 Báo cáo</summary>
                                                <form method="POST" action="{{ route('reports.store') }}" class="mt-2 space-y-2 rounded-xl bg-paper-2 p-2">
                                                    @csrf
                                                    <input type="hidden" name="comment_id" value="{{ $reply->id }}">
                                                    <select name="reason" required aria-label="Lý do báo cáo trả lời" class="w-full rounded-lg border border-line bg-white px-2 py-1.5 text-xs">
                                                        <option value="">Lý do…</option>
                                                        <option value="Spam">Spam</option>
                                                        <option value="Nội dung xúc phạm">Nội dung xúc phạm</option>
                                                        <option value="Người khác phạm">Người khác phạm</option>
                                                        <option value="Khác">Khác</option>
                                                    </select>
                                                    <x-ui.button type="submit" variant="secondary" size="sm">Gửi báo cáo</x-ui.button>
                                                </form>
                                            </details>
                                        @endif
                                    @endauth
                                    <div class="mt-1.5 text-sm leading-relaxed text-ink-soft uom-prose">
                                        @if ($reply->deleted_at)
                                            <em class="text-ink-faint">Bình luận đã xóa</em>
                                        @else
                                            {{ $reply->body }}
                                        @endif
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </li>
        @empty
            <li>
                <x-ui.empty-state icon="💬" :title="__('uom.comment.empty_title')" :description="__('uom.comment.empty_body')" />
            </li>
        @endforelse
    </ol>

    @if ($comments->hasMorePages())
        @php
            $params = array_filter(['type' => $typeFilter === 'all' ? null : $typeFilter, 'cursor' => $comments->nextCursor()?->encode()]);
        @endphp
        <div class="mt-5 text-center">
            <x-ui.button :href="route('ideas.show', $idea->public_id.'-'.$idea->slug).'?'.http_build_query($params).'#binh-luan'" variant="secondary" size="sm">
                Tải thêm bình luận
            </x-ui.button>
        </div>
    @endif
</section>
