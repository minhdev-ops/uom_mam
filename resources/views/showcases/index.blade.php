@extends('layouts.app')

@section('title', 'Trưng bày sản phẩm — Ươm')

@section('content')
    <section class="uom-dots rounded-3xl border border-coral-100 bg-gradient-to-br from-berry-50 via-paper-2 to-sprout-50 px-5 py-8 sm:px-8 sm:py-10">
        <div class="mx-auto max-w-2xl text-center">
            <p class="mb-2 inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-berry-700 shadow-soft">
                ✨ bảng trưng bày cộng đồng
            </p>
            <h1 class="text-2xl font-bold leading-tight text-ink sm:text-4xl">Sản phẩm đã được làm ra 🌱</h1>
            <p class="mt-3 text-sm leading-relaxed text-ink-soft sm:text-base">
                Những ý tưởng đã nảy mầm thành web, ứng dụng di động hay thứ gì đó thật. Cùng chiêm ngưỡng và học hỏi nhau nhé!
            </p>

            <div class="mt-6 flex flex-wrap justify-center gap-2">
                @auth
                    <x-ui.button :href="route('showcases.create')" variant="primary" size="lg">🚀 Trưng bày sản phẩm của tôi</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="primary" size="lg">🚀 Đăng nhập để trưng bày</x-ui.button>
                @endauth
            </div>
        </div>
    </section>

    <nav aria-label="Lọc nền tảng" class="mt-6 flex flex-wrap items-center gap-2">
        <a href="{{ route('showcases.index') }}"
           @if ($platform === '') aria-current="page" @endif
           class="inline-flex min-h-10 items-center gap-1.5 rounded-2xl px-3.5 py-2 text-sm font-semibold transition {{ $platform === '' ? 'bg-ink text-white shadow-soft' : 'border border-line bg-white text-ink-soft hover:border-coral-200 hover:text-ink' }}">
            Tất cả
        </a>
        @foreach ($platforms as $key => $label)
            <a href="{{ route('showcases.index', ['platform' => $key]) }}"
               @if ($platform === $key) aria-current="page" @endif
               class="inline-flex min-h-10 items-center gap-1.5 rounded-2xl px-3.5 py-2 text-sm font-semibold transition {{ $platform === $key ? 'bg-ink text-white shadow-soft' : 'border border-line bg-white text-ink-soft hover:border-coral-200 hover:text-ink' }}">
                {{ $key === 'web' ? '🌐' : ($key === 'mobile' ? '📱' : '🧩') }} {{ $label }}
            </a>
        @endforeach
    </nav>

    @if ($showcases->isNotEmpty())
        <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($showcases as $showcase)
                <article class="group flex h-full flex-col overflow-hidden rounded-3xl border border-line bg-white shadow-soft transition hover:-translate-y-0.5 hover:border-coral-200 hover:shadow-pop">
                    <a href="{{ $showcase->pageUrl() }}" class="block aspect-[16/10] overflow-hidden bg-gradient-to-br from-coral-50 to-sprout-50">
                        @if ($showcase->coverUrl())
                            <img src="{{ $showcase->coverUrl() }}" alt="Ảnh chụp màn hình {{ $showcase->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
                        @else
                            <span class="grid h-full w-full place-items-center text-5xl" aria-hidden="true">{{ $showcase->platformEmoji() }}</span>
                        @endif
                    </a>

                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge color="berry">{{ $showcase->platformEmoji() }} {{ $showcase->platformLabel() }}</x-ui.badge>
                            @if ($showcase->screenshots->count() > 0)
                                <span class="text-xs text-ink-faint">📸 {{ $showcase->screenshots->count() }} ảnh</span>
                            @endif
                        </div>

                        <h2 class="text-base font-bold leading-snug text-ink">
                            <a href="{{ $showcase->pageUrl() }}" class="hover:text-coral-600">{{ $showcase->title }}</a>
                        </h2>

                        <p class="line-clamp-2 text-sm leading-relaxed text-ink-soft">{{ \Illuminate\Support\Str::limit($showcase->description, 120) }}</p>

                        <div class="mt-auto flex items-center gap-2 border-t border-line/70 pt-3 text-xs text-ink-faint">
                            <x-ui.avatar :name="$showcase->author?->name ?? 'Ẩn danh'" size="sm" />
                            <span class="font-medium text-ink-soft">{{ $showcase->author?->displayName() ?? 'Người dùng đã xóa' }}</span>
                            <time class="ml-auto" datetime="{{ $showcase->published_at?->toIso8601String() }}">{{ $showcase->published_at?->diffForHumans(short: true) }}</time>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($showcases->hasMorePages())
            <div class="mt-8 text-center">
                <x-ui.button :href="route('showcases.index', array_filter(['platform' => $platform ?: null, 'cursor' => $showcases->nextCursor()?->encode()]))" variant="secondary" size="lg">
                    Tải thêm sản phẩm
                </x-ui.button>
            </div>
        @endif
    @else
        <div class="mt-6">
            <x-ui.empty-state icon="🎨" title="Chưa có sản phẩm nào ở đây" description="Hãy là người đầu tiên trưng bày sản phẩm mình đã làm cho cộng đồng chiêm ngưỡng nhé!">
                @if ($platform !== '')
                    <x-ui.button :href="route('showcases.index')" variant="secondary">Xem tất cả</x-ui.button>
                @endif
                <x-ui.button :href="route('showcases.create')" variant="primary">Trưng bày sản phẩm</x-ui.button>
            </x-ui.empty-state>
        </div>
    @endif
@endsection
