@extends('layouts.app')

@section('title', 'Kiểm duyệt — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-4xl space-y-8">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wide text-coral-700">🛡️ Khu vực kiểm duyệt</p>
            <h1 class="mt-1 text-2xl font-bold text-ink">Hàng đợi kiểm duyệt</h1>
            <p class="mt-1 text-sm text-ink-soft">
                Mọi thao tác ẩn, khôi phục, khoá tài khoản đều ghi vào nhật ký kèm lý do.
                <a class="uom-link" href="{{ \Filament\Facades\Filament::getUrl() }}">Mở trang quản trị đầy đủ →</a>
                · <a class="uom-link" href="{{ route('mod.password.edit') }}">Đổi mật khẩu quản trị</a>
            </p>
            @if (auth()->user()->passwordIsStale())
                <div class="mt-3 rounded-2xl border border-butter-100 bg-butter-50 px-4 py-3 text-sm text-butter-700" role="alert">
                    🔐 Mật khẩu quản trị chưa được đổi trong 6 tháng (hoặc chưa từng đổi).
                    <a class="uom-link font-semibold" href="{{ route('mod.password.edit') }}">Đổi mật khẩu ngay →</a>
                </div>
            @endif
        </header>

        <section aria-labelledby="pending-title">
            <h2 id="pending-title" class="mb-3 text-base font-bold text-ink">⏳ Bài chờ duyệt <span class="text-ink-faint">({{ $pendingIdeas->count() }})</span></h2>

            @forelse ($pendingIdeas as $pendingIdea)
                <article class="mb-3 rounded-3xl border border-butter-200 bg-white p-4 shadow-soft">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-faint">
                        <span class="text-ink-faint">{{ $pendingIdea->is_anonymous ? '🕶️ Ẩn danh (tác giả thật bên dưới)' : '👤 '.$pendingIdea->author?->displayName() }}</span>
                        @if ($pendingIdea->is_anonymous)
                            <span class="text-xs">— {{ $pendingIdea->author?->displayName() }} ({{ $pendingIdea->author?->email }})</span>
                        @endif
                        <time class="ml-auto" datetime="{{ $pendingIdea->updated_at?->toIso8601String() }}">{{ $pendingIdea->updated_at?->diffForHumans(short: true) }}</time>
                    </div>

                    <a class="uom-link mt-1 block font-semibold" href="{{ $pendingIdea->url() }}">{{ $pendingIdea->title }}</a>
                    @foreach ($pendingIdea->tags as $pendingTag)
                        <x-ui.tag-pill>{{ $pendingTag->name }}</x-ui.tag-pill>
                    @endforeach
                    <p class="mt-2 text-sm text-ink-soft">{{ \Illuminate\Support\Str::limit((string) $pendingIdea->problem, 220) }}</p>

                    <div class="mt-3 flex flex-wrap items-start gap-2">
                        <form method="POST" action="{{ route('mod.ideas.approve', $pendingIdea) }}">
                            @csrf
                            <x-ui.button type="submit" variant="sprout" size="sm">✓ Duyệt đăng bài</x-ui.button>
                        </form>

                        <details class="flex-1">
                            <summary class="cursor-pointer text-sm text-coral-700">Trả về nháp cho tác giả sửa…</summary>
                            <form method="POST" action="{{ route('mod.ideas.reject', $pendingIdea) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                @csrf
                                <label class="min-w-0 flex-1 text-xs font-medium text-ink-soft">Lý do trả bài (tác giả sẽ thấy)<input name="reason" required minlength="5" maxlength="255" placeholder="Ví dụ: Thiếu số liệu người dùng, bổ sung thêm" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></label>
                                <x-ui.button type="submit" variant="secondary" size="sm">Trả về nháp</x-ui.button>
                            </form>
                        </details>
                    </div>
                </article>
            @empty
                <x-ui.empty-state icon="🌿" title="Không có bài nào chờ duyệt" description="Bài mới người dùng gửi sẽ xuất hiện ở đây." />
            @endforelse
        </section>

        <section aria-labelledby="reports-title">
            <h2 id="reports-title" class="mb-3 text-base font-bold text-ink">🚩 Báo cáo chờ xử lý <span class="text-ink-faint">({{ $reports->count() }})</span></h2>

            @forelse ($reports as $report)
                <article class="mb-3 rounded-3xl border border-line bg-white p-4 shadow-soft">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-faint">
                        <x-ui.badge color="coral">{{ $report->reason }}</x-ui.badge>
                        <span>bởi {{ $report->reporter?->displayName() ?? 'Ẩn danh' }}</span>
                        <time class="ml-auto" datetime="{{ $report->created_at?->toIso8601String() }}">{{ $report->created_at?->diffForHumans(short: true) }}</time>
                    </div>

                    @if ($report->idea)
                        <p class="mt-2 text-sm">
                            <span class="text-ink-faint">Bài:</span>
                            <a class="uom-link font-semibold" href="{{ $report->idea->pageUrl() }}">{{ $report->idea->title }}</a>
                            <span class="text-xs text-ink-faint">— {{ $report->idea->state->label() }}</span>
                        </p>
                    @endif

                    @if ($report->comment)
                        <div class="mt-2 rounded-2xl bg-paper-2 p-3 text-sm text-ink-soft">
                            <p class="text-xs text-ink-faint">Bình luận của {{ $report->comment->user?->displayName() }} ở bài
                                <a class="uom-link" href="{{ $report->comment->idea?->pageUrl() }}">{{ $report->comment->idea?->title }}</a>:
                            </p>
                            <p class="mt-1">{{ \Illuminate\Support\Str::limit($report->comment->body, 240) }}</p>
                        </div>
                    @endif

                    @if ($report->showcase)
                        <p class="mt-2 text-sm">
                            <span class="text-ink-faint">Sản phẩm trưng bày:</span>
                            <a class="uom-link font-semibold" href="{{ $report->showcase->pageUrl() }}">{{ $report->showcase->title }}</a>
                            <span class="text-xs text-ink-faint">— {{ $report->showcase->isHidden() ? 'Đang ẩn' : 'Đang hiện' }}</span>
                        </p>
                    @endif

                    @if ($report->note)
                        <p class="mt-2 text-xs text-ink-soft">Ghi chú: {{ $report->note }}</p>
                    @endif

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('mod.reports.resolve', $report) }}">
                            @csrf
                            <input type="hidden" name="status" value="resolved">
                            <x-ui.button type="submit" variant="sprout" size="sm">✓ Đã xử lý</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('mod.reports.resolve', $report) }}">
                            @csrf
                            <input type="hidden" name="status" value="dismissed">
                            <x-ui.button type="submit" variant="secondary" size="sm">Bỏ qua</x-ui.button>
                        </form>

                        @if ($report->idea && $report->idea->state === \App\Enums\IdeaState::Published)
                            <details class="w-full">
                                <summary class="mt-1 cursor-pointer text-sm text-coral-700">Ẩn bài này…</summary>
                                <form method="POST" action="{{ route('mod.ideas.hide', $report->idea) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                    @csrf
                                    <input name="reason" aria-label="Lý do kiểm duyệt" required minlength="5" maxlength="255" placeholder="Lý do ẩn bài (bắt buộc)" class="min-w-0 flex-1 rounded-xl border border-line px-3 py-2 text-sm">
                                    <x-ui.button type="submit" variant="danger" size="sm">Ẩn bài</x-ui.button>
                                </form>
                            </details>
                        @endif

                        @if ($report->comment && $report->comment->hidden_at === null)
                            <details class="w-full">
                                <summary class="mt-1 cursor-pointer text-sm text-coral-700">Ẩn bình luận này…</summary>
                                <form method="POST" action="{{ route('mod.comments.hide', $report->comment) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                    @csrf
                                    <input name="reason" aria-label="Lý do kiểm duyệt" required minlength="5" maxlength="255" placeholder="Lý do ẩn bình luận (bắt buộc)" class="min-w-0 flex-1 rounded-xl border border-line px-3 py-2 text-sm">
                                    <x-ui.button type="submit" variant="danger" size="sm">Ẩn bình luận</x-ui.button>
                                </form>
                            </details>
                        @endif

                        @if ($report->showcase && ! $report->showcase->isHidden())
                            <details class="w-full">
                                <summary class="mt-1 cursor-pointer text-sm text-coral-700">Ẩn sản phẩm trưng bày này…</summary>
                                <form method="POST" action="{{ route('mod.showcases.hide', $report->showcase) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                    @csrf
                                    <input name="reason" aria-label="Lý do kiểm duyệt" required minlength="5" maxlength="255" placeholder="Lý do ẩn sản phẩm (bắt buộc)" class="min-w-0 flex-1 rounded-xl border border-line px-3 py-2 text-sm">
                                    <x-ui.button type="submit" variant="danger" size="sm">Ẩn sản phẩm</x-ui.button>
                                </form>
                            </details>
                        @endif
                    </div>
                </article>
            @empty
                <x-ui.empty-state icon="🎉" title="Không còn báo cáo nào" description="Hàng đợi đang trống. Cảm ơn bạn đã giữ vườn ý tưởng sạch sẽ!" />
            @endforelse
        </section>

        <section aria-labelledby="hidden-title">
            <h2 id="hidden-title" class="mb-3 text-base font-bold text-ink">🙈 Bài đang ẩn <span class="text-ink-faint">({{ $hiddenIdeas->count() }})</span></h2>

            @forelse ($hiddenIdeas as $hiddenIdea)
                <article class="mb-3 rounded-3xl border border-line bg-white p-4 shadow-soft">
                    <a class="uom-link font-semibold" href="{{ $hiddenIdea->url() }}">{{ $hiddenIdea->title }}</a>
                    <p class="text-xs text-ink-faint">của {{ $hiddenIdea->author?->displayName() }}</p>

                    <div class="mt-3 flex flex-wrap items-start gap-3">
                        <form method="POST" action="{{ route('mod.ideas.restore', $hiddenIdea) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <input name="reason" aria-label="Lý do kiểm duyệt" required minlength="5" maxlength="255" placeholder="Lý do khôi phục (bắt buộc)" class="min-w-0 flex-1 rounded-xl border border-line px-3 py-2 text-sm">
                            <x-ui.button type="submit" variant="sprout" size="sm">Khôi phục</x-ui.button>
                        </form>

                        <form method="POST" action="{{ route('mod.ideas.duplicate', $hiddenIdea) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <input name="duplicate_of_id" type="number" min="1" required placeholder="ID bài gốc" class="w-28 rounded-xl border border-line px-3 py-2 text-sm">
                            <input name="reason" aria-label="Lý do (không bắt buộc)" maxlength="255" placeholder="Lý do (không bắt buộc)" class="w-40 rounded-xl border border-line px-3 py-2 text-sm">
                            <x-ui.button type="submit" variant="secondary" size="sm">Gắn trùng</x-ui.button>
                        </form>
                    </div>
                </article>
            @empty
                <x-ui.empty-state icon="🍃" title="Không có bài nào đang ẩn" />
            @endforelse
        </section>

        <section aria-labelledby="hidden-showcase-title">
            <h2 id="hidden-showcase-title" class="mb-3 text-base font-bold text-ink">🎨 Sản phẩm trưng bày đang ẩn <span class="text-ink-faint">({{ $hiddenShowcases->count() }})</span></h2>

            @forelse ($hiddenShowcases as $hiddenShowcase)
                <article class="mb-3 rounded-3xl border border-line bg-white p-4 shadow-soft">
                    <a class="uom-link font-semibold" href="{{ $hiddenShowcase->pageUrl() }}">{{ $hiddenShowcase->title }}</a>
                    <p class="text-xs text-ink-faint">của {{ $hiddenShowcase->author?->displayName() }}</p>
                    <form method="POST" action="{{ route('mod.showcases.restore', $hiddenShowcase) }}" class="mt-3 flex flex-wrap items-end gap-2">
                        @csrf
                        <input name="reason" aria-label="Lý do kiểm duyệt" required minlength="5" maxlength="255" placeholder="Lý do khôi phục (bắt buộc)" class="min-w-0 flex-1 rounded-xl border border-line px-3 py-2 text-sm">
                        <x-ui.button type="submit" variant="sprout" size="sm">Khôi phục</x-ui.button>
                    </form>
                </article>
            @empty
                <x-ui.empty-state icon="🍃" title="Không có sản phẩm trưng bày nào đang ẩn" />
            @endforelse
        </section>

        <section aria-labelledby="banned-title">
            <h2 id="banned-title" class="mb-3 text-base font-bold text-ink">🚫 Tài khoản bị khoá <span class="text-ink-faint">({{ $bannedUsers->count() }})</span></h2>

            @forelse ($bannedUsers as $bannedUser)
                <article class="mb-3 rounded-3xl border border-line bg-white p-4 shadow-soft">
                    <p class="font-semibold text-ink">{{ $bannedUser->displayName() }} <span class="text-xs font-normal text-ink-faint">{{ $bannedUser->email }}</span></p>
                    <p class="text-xs text-ink-faint">khoá lúc {{ $bannedUser->banned_at?->format('d/m/Y H:i') }}</p>
                    <form method="POST" action="{{ route('mod.users.unban', $bannedUser) }}" class="mt-3 flex flex-wrap items-end gap-2">
                        @csrf
                        <input name="reason" aria-label="Lý do (không bắt buộc)" maxlength="255" placeholder="Lý do mở khoá (không bắt buộc)" class="min-w-0 flex-1 rounded-xl border border-line px-3 py-2 text-sm">
                        <x-ui.button type="submit" variant="sprout" size="sm">Mở khoá</x-ui.button>
                    </form>
                </article>
            @empty
                <x-ui.empty-state icon="🕊️" title="Không có tài khoản nào bị khoá" />
            @endforelse
        </section>
    </div>
@endsection
