@extends('layouts.app')

@php
    /** @var \App\Models\Idea $idea */
    $percent = (int) round(((float) ($similarity ?? 0)) * 100);
    $maxPercent = (int) round(config('uom.fork_similarity_max') * 100);
    $tooSimilar = $percent >= $maxPercent;
@endphp

@section('title', 'Phát triển tiếp — '.$idea->title.' — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-5xl" data-composer>
        <header class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-berry-700">🌿 Bản Fork đang nháp</p>
            <h1 class="mt-1 text-2xl font-bold text-ink">Phát triển tiếp: {{ $parent->title }}</h1>
            <p class="mt-1 text-sm text-ink-soft">
                Bản gốc của <span class="font-medium">{{ $parent->is_anonymous ? 'Ẩn danh' : '@'.($parent->author?->username ?? 'an-danh') }}</span>.
                Sửa nội dung cho khác biệt rõ ràng rồi ghi rõ bạn thay đổi gì.
            </p>
        </header>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-3xl border border-line bg-paper-2 p-5">
                <h2 class="text-xs font-bold uppercase tracking-wide text-ink-faint">Bản gốc</h2>
                <h3 class="mt-2 font-bold text-ink">{{ $parent->title }}</h3>
                <div class="mt-3 space-y-3 text-sm">
                    <div><p class="text-xs font-semibold text-ink-faint">Vấn đề</p><div class="uom-prose text-ink-soft">{{ $parent->problem }}</div></div>
                    <div><p class="text-xs font-semibold text-ink-faint">Giải pháp</p><div class="uom-prose text-ink-soft">{{ $parent->solution }}</div></div>
                    <div><p class="text-xs font-semibold text-ink-faint">Đối tượng</p><div class="uom-prose text-ink-soft">{{ $parent->audience }}</div></div>
                </div>
            </section>

            <form id="forkContentForm" method="POST" action="{{ route('ideas.update', $idea) }}" data-autosave class="space-y-4 rounded-3xl border border-line bg-white p-5 shadow-soft">
                @csrf
                @method('PATCH')
                <input type="hidden" name="lock_version" value="{{ $idea->lock_version }}">

                <h2 class="text-xs font-bold uppercase tracking-wide text-sprout-700">Bản của bạn</h2>
                <p class="text-xs text-ink-faint">Tự lưu sau 10 giây ngừng gõ. Sửa xong bấm “Xuất bản bản Fork” — hệ thống sẽ lưu trước rồi kiểm độ giống.</p>

                <div>
                    <label for="title" class="mb-1.5 block text-sm font-semibold text-ink">Tiêu đề</label>
                    <x-ui.input id="title" name="title" type="text" :value="old('title', $idea->title)" maxlength="100" />
                </div>
                <div>
                    <label for="problem" class="mb-1.5 block text-sm font-semibold text-ink">Vấn đề</label>
                    <x-ui.textarea id="problem" name="problem" rows="4" maxlength="1000">{{ old('problem', $idea->problem) }}</x-ui.textarea>
                </div>
                <div>
                    <label for="solution" class="mb-1.5 block text-sm font-semibold text-ink">Giải pháp</label>
                    <x-ui.textarea id="solution" name="solution" rows="5" maxlength="2000">{{ old('solution', $idea->solution) }}</x-ui.textarea>
                </div>
                <div>
                    <label for="audience" class="mb-1.5 block text-sm font-semibold text-ink">Đối tượng hưởng lợi</label>
                    <x-ui.textarea id="audience" name="audience" rows="2" maxlength="500">{{ old('audience', $idea->audience) }}</x-ui.textarea>
                </div>

                <div class="rounded-2xl bg-paper-2 p-3 text-xs text-ink-soft">
                    Độ giống so với bản gốc:
                    <span class="font-bold {{ $tooSimilar ? 'text-coral-700' : 'text-sprout-700' }}">{{ $percent }}%</span>
                    <span class="text-ink-faint">(cần dưới {{ $maxPercent }}% khi xuất bản)</span>
                    @if ($tooSimilar)
                        <p class="mt-1 text-coral-700">Hãy sửa thêm cho khác biệt rõ ràng — chỉ đổi vài chữ sẽ không được tính là phát triển tiếp.</p>
                    @endif
                </div>

                <x-ui.button type="submit" variant="secondary" size="md" class="w-full">Lưu thay đổi</x-ui.button>
                <span data-save-status class="block text-center text-xs text-ink-faint" aria-live="polite"></span>
            </form>
        </div>

        <form method="POST" action="{{ route('forks.publish', $idea) }}" data-flush-form="forkContentForm" class="mt-6 space-y-3 rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
            @csrf
            <label for="change_summary" class="block text-sm font-semibold text-ink">Tôi thay đổi gì? <span class="text-coral-500">*</span></label>
            <p class="text-xs text-ink-faint">Từ 30 đến 300 ký tự. Nói rõ bạn sửa gì so với bản gốc.</p>
            <x-ui.textarea id="change_summary" name="change_summary" rows="3" minlength="30" maxlength="300" required placeholder="Ví dụ: Thêm danh sách mua sắm theo tuần, chế độ chia sẻ thực đơn với bạn cùng phòng…">{{ old('change_summary') }}</x-ui.textarea>
            @error('change_summary')
                <p class="text-xs text-coral-700">{{ $message }}</p>
            @enderror
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a class="uom-link text-sm" href="{{ $parent->url() }}">← Về bài gốc</a>
                <x-ui.button type="submit" variant="sprout" size="lg">🚀 Xuất bản bản Fork</x-ui.button>
            </div>
        </form>
    </div>
@endsection
