@props(['idea', 'userVotes' => []])

@php
    /** @var \App\Models\Idea $idea */
    $counts = $idea->voteCounts();
    $isOwner = auth()->id() === $idea->author_id;
    $canVote = auth()->check() && ! $isOwner && auth()->user()->canWrite();
@endphp

<div data-vote-box data-idea-id="{{ $idea->id }}" class="rounded-3xl border border-line bg-white p-4 shadow-soft sm:p-5">
    <div class="mb-3 flex items-center justify-between gap-2">
        <h2 class="text-xs font-bold uppercase tracking-wide text-ink-faint">Cộng đồng đánh giá</h2>
        @if ($isOwner)
            <span class="text-xs text-ink-faint">Bài của bạn</span>
        @endif
    </div>

    <div class="grid gap-2 sm:grid-cols-3">
        @foreach (\App\Enums\VoteCriterion::cases() as $criterion)
            @php
                $active = in_array($criterion->value, $userVotes, true);
                $count = $counts[$criterion->value] ?? 0;
            @endphp
            <button type="button"
                    data-vote="{{ $criterion->value }}"
                    data-active="{{ $active ? '1' : '0' }}"
                    aria-pressed="{{ $active ? 'true' : 'false' }}"
                    @disabled(! $canVote)
                    title="{{ $criterion->question() }}"
                    class="vote-btn {{ $active ? 'is-active' : '' }}">
                <span class="block text-[11px] font-semibold uppercase tracking-wide opacity-80">{{ $criterion->label() }}</span>
                <span class="mt-1 flex items-baseline gap-1.5">
                    <span aria-hidden="true">{{ $criterion->emoji() }}</span>
                    <span data-vote-count class="text-lg font-bold leading-none">{{ $count }}</span>
                    <span class="text-[11px] opacity-70">người</span>
                </span>
            </button>
        @endforeach
    </div>

    <p data-vote-error class="mt-2 text-xs text-coral-700" role="status" aria-live="polite"></p>

    <p class="mt-3 text-xs leading-relaxed text-ink-faint">
        @guest
            <a href="{{ route('login') }}" class="uom-link">Đăng nhập</a> để đánh giá theo nhu cầu thật, khả thi và sẵn sàng trả tiền.
        @else
            @if ($isOwner)
                Bạn không thể bỏ phiếu cho ý tưởng của chính mình — hãy chờ cộng đồng đánh giá.
            @elseif (! auth()->user()->hasVerifiedEmail())
                Bạn cần <a href="{{ route('verification.notice') }}" class="uom-link">xác minh email</a> trước khi bỏ phiếu.
            @elseif (auth()->user()->isBanned())
                Tài khoản của bạn đang bị khoá nên chưa bỏ phiếu được.
            @else
                Bật/tắt từng tiêu chí. Không có phiếu phản đối: muốn phản biện, hãy viết “Chỉ ra lỗ hổng” bên dưới.
            @endif
        @endguest
    </p>
</div>

@once
    <style>
        .vote-btn {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            min-height: 3.5rem;
            padding: 0.625rem 0.875rem;
            border: 1px solid var(--color-line);
            border-radius: 1rem;
            background: var(--color-paper-2);
            color: var(--color-ink-soft);
            text-align: left;
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }
        .vote-btn:hover:not(:disabled) { border-color: var(--color-coral-200); background: var(--color-coral-50); }
        .vote-btn.is-active { border-color: var(--color-sprout-500); background: var(--color-sprout-50); color: var(--color-sprout-700); }
        .vote-btn:disabled { cursor: not-allowed; opacity: 0.6; }
    </style>
@endonce
