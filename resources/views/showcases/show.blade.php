@extends('layouts.app')

@php
    /** @var \App\Models\Showcase $showcase */
    $user = auth()->user();
    $canManage = $showcase->isOwner($user);
@endphp

@section('title', $showcase->title.' — Trưng bày — Ươm')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($showcase->description), 155))
@section('canonical', $showcase->pageUrl())

@if ($showcase->isHidden())
    @section('noindex', '1')
@endif

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <a href="{{ route('showcases.index') }}" class="uom-link text-sm">← Về trang trưng bày</a>

        @if ($showcase->isHidden())
            <x-ui.alert variant="warning">
                Sản phẩm này đang bị ẩn khỏi trang trưng bày và chờ kiểm duyệt viên xem xét.
            </x-ui.alert>
        @endif

        <article class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge color="berry">{{ $showcase->platformEmoji() }} {{ $showcase->platformLabel() }}</x-ui.badge>
                <time class="text-xs text-ink-faint" datetime="{{ $showcase->published_at?->toIso8601String() }}">
                    đăng {{ $showcase->published_at?->diffForHumans() }}
                </time>
            </div>

            <h1 class="mt-3 break-words text-2xl font-bold leading-snug text-ink sm:text-3xl">{{ $showcase->title }}</h1>

            <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-ink-faint">
                <span class="inline-flex items-center gap-2">
                    <x-ui.avatar :name="$showcase->author?->name ?? 'Ẩn danh'" size="sm" />
                    <span class="font-medium text-ink-soft">{{ $showcase->author?->displayName() ?? 'Người dùng đã xóa' }}</span>
                </span>
            </div>

            @if ($showcase->screenshots->isNotEmpty())
                @php $first = $showcase->screenshots->first(); @endphp
                <figure class="mt-5 overflow-hidden rounded-2xl border border-line bg-paper-2">
                    <img id="showcase-main" src="{{ $first->url() }}" alt="Ảnh chụp màn hình {{ $showcase->title }}" class="mx-auto max-h-[28rem] w-full object-contain">
                </figure>

                @if ($showcase->screenshots->count() > 1)
                    <div class="mt-3 flex flex-wrap gap-2" role="list" aria-label="Ảnh chụp màn hình khác">
                        @foreach ($showcase->screenshots as $shot)
                            <button type="button" class="showcase-thumb h-16 w-24 overflow-hidden rounded-xl border-2 border-line bg-paper-2 transition hover:border-coral-300" data-src="{{ $shot->url() }}" aria-label="Xem ảnh {{ $loop->iteration }}">
                                <img src="{{ $shot->url() }}" alt="" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                    <script>
                        document.querySelectorAll('.showcase-thumb').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                document.getElementById('showcase-main').src = btn.dataset.src;
                                document.querySelectorAll('.showcase-thumb').forEach((b) => b.classList.remove('border-coral-500'));
                                btn.classList.add('border-coral-500');
                            });
                        });
                    </script>
                @endif
            @else
                <div class="mt-5 grid h-52 place-items-center rounded-2xl border border-dashed border-coral-200 bg-paper-2 text-5xl" aria-hidden="true">
                    {{ $showcase->platformEmoji() }}
                </div>
            @endif

            <div class="uom-prose mt-5 text-base text-ink">{{ $showcase->description }}</div>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <a href="{{ $showcase->url }}" target="_blank" rel="ugc nofollow noopener"
                   class="inline-flex min-h-11 items-center gap-2 rounded-2xl bg-sprout-500 px-4 py-2 text-sm font-semibold text-white shadow-soft transition hover:bg-sprout-600">
                    🔗 Mở sản phẩm
                </a>
                <span class="max-w-full truncate text-xs text-ink-faint" title="{{ $showcase->url }}">{{ $showcase->url }}</span>
            </div>

            @if ($canManage)
                <div class="mt-5 flex flex-wrap gap-2 border-t border-line/70 pt-4">
                    <x-ui.button :href="route('showcases.edit', $showcase)" variant="secondary" size="sm">✏️ Sửa</x-ui.button>
                    <form method="POST" action="{{ route('showcases.destroy', $showcase) }}" onsubmit="return confirm('Gỡ sản phẩm này khỏi trang trưng bày? Ảnh đã tải lên cũng bị xoá.')">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="ghost" size="sm" class="text-coral-700">Gỡ sản phẩm</x-ui.button>
                    </form>
                </div>
            @endif

            @auth
                @if (! $canManage)
                    <details class="mt-4 text-sm">
                        <summary class="cursor-pointer text-ink-soft">🚩 Báo cáo sản phẩm này</summary>
                        <form method="POST" action="{{ route('reports.store') }}" class="mt-2 max-w-sm space-y-2 rounded-2xl bg-paper-2 p-3">
                            @csrf
                            <input type="hidden" name="showcase_id" value="{{ $showcase->id }}">
                            <select name="reason" required class="w-full rounded-xl border border-line bg-white px-3 py-2 text-sm">
                                <option value="">Chọn lý do…</option>
                                <option value="Spam">Spam</option>
                                <option value="Nội dung xúc phạm">Nội dung xúc phạm</option>
                                <option value="Sai chủ đề">Sai chủ đề</option>
                                <option value="Khác">Khác</option>
                            </select>
                            <textarea name="note" rows="2" maxlength="1000" placeholder="Ghi chú thêm (không bắt buộc)" class="w-full rounded-xl border border-line bg-white px-3 py-2 text-sm"></textarea>
                            <x-ui.button type="submit" variant="secondary" size="sm">Gửi báo cáo</x-ui.button>
                        </form>
                    </details>
                @endif
            @endauth
        </article>
    </div>
@endsection
