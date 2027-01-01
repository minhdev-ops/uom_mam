@extends('layouts.app')

@section('title', 'Ươm — Nơi ý tưởng thô được nảy mầm')

@php
    $q = $q ?? '';

    $activeParams = array_filter([
        'sort' => $sort !== 'newest' ? $sort : null,
        'status' => $status ?: null,
        'tags' => $tagSlugs->isNotEmpty() ? $tagSlugs->implode(',') : null,
        'all_time' => request()->boolean('all_time') ? 1 : null,
        'q' => $q !== '' ? $q : null,
    ], fn ($value) => $value !== null);

    $hasFilters = $tagSlugs->isNotEmpty() || $status !== '' || $sort !== 'newest' || request()->boolean('all_time') || $q !== '';

    $toggleTag = function (string $slug) use ($tagSlugs, $activeParams) {
        $slugs = $tagSlugs->all();
        if (in_array($slug, $slugs, true)) {
            $slugs = array_values(array_diff($slugs, [$slug]));
        } elseif (count($slugs) < 3) {
            $slugs[] = $slug;
        }
        $params = $activeParams;
        $params['tags'] = $slugs === [] ? null : implode(',', $slugs);
        return route('feed', array_filter($params, fn ($value) => $value !== null));
    };

    $tabs = [
        'newest' => ['label' => 'Mới nhất', 'emoji' => '🌤️'],
        'pay' => ['label' => 'Muốn trả tiền', 'emoji' => '💳'],
        'hot' => ['label' => 'Đang sôi nổi', 'emoji' => '🔥'],
    ];

    $statusLabels = [
        'seeking_feedback' => 'Đang xin góp ý',
        'claimed' => 'Đã có người nhận làm',
        'shipped' => 'Đã ra sản phẩm',
    ];
@endphp

@section('content')
    <section class="uom-dots rounded-3xl border border-coral-100 bg-gradient-to-br from-sprout-50 via-paper-2 to-coral-50 px-5 py-8 sm:px-8 sm:py-10">
        <div class="mx-auto max-w-2xl text-center">
            <p class="mb-2 inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-sprout-700 shadow-soft">
                🌱 vườn ý tưởng cộng đồng
            </p>
            <h1 class="text-2xl font-bold leading-tight text-ink sm:text-4xl">{{ __('uom.feed.title') }}</h1>
            <p class="mt-3 text-sm leading-relaxed text-ink-soft sm:text-base">{{ __('uom.feed.subtitle') }}</p>

            <div class="mt-6 flex flex-wrap justify-center gap-2">
                @auth
                    <x-ui.button :href="route('ideas.create')" variant="primary" size="lg">💡 Đăng ý tưởng</x-ui.button>
                @else
                    <x-ui.button :href="route('register')" variant="primary" size="lg">🌱 Tham gia</x-ui.button>
                    <x-ui.button :href="route('login')" variant="secondary" size="lg">Đăng nhập</x-ui.button>
                @endauth
            </div>
        </div>
    </section>

    <nav aria-label="Sắp xếp" class="mt-6 flex flex-wrap items-center gap-2">
        @foreach ($tabs as $key => $tab)
            @php
                $params = $activeParams;
                $params['sort'] = $key === 'newest' ? null : $key;
                $isActive = $sort === $key;
            @endphp
            <a href="{{ route('feed', array_filter($params, fn ($value) => $value !== null)) }}"
               @if ($isActive) aria-current="page" @endif
               class="inline-flex min-h-10 items-center gap-1.5 rounded-2xl px-3.5 py-2 text-sm font-semibold transition {{ $isActive ? 'bg-ink text-white shadow-soft' : 'border border-line bg-white text-ink-soft hover:border-coral-200 hover:text-ink' }}">
                <span aria-hidden="true">{{ $tab['emoji'] }}</span>{{ $tab['label'] }}
            </a>
        @endforeach

        @if ($sort === 'pay')
            @php
                $params = $activeParams;
                $params['all_time'] = request()->boolean('all_time') ? null : 1;
            @endphp
            <a href="{{ route('feed', array_filter($params, fn ($value) => $value !== null)) }}"
               class="inline-flex min-h-10 items-center rounded-2xl border border-line bg-white px-3 text-xs font-medium text-ink-soft hover:border-coral-200">
                {{ request()->boolean('all_time') ? 'Chỉ 30 ngày' : 'Mọi lúc' }}
            </a>
        @endif
    </nav>

    <section aria-label="Bộ lọc" class="mt-4 rounded-3xl border border-line bg-white p-4 shadow-soft">
        <div class="space-y-3">
            <form method="GET" action="{{ route('feed') }}" role="search" class="flex flex-wrap items-center gap-2">
                @foreach (array_filter(['sort' => $sort !== 'newest' ? $sort : null, 'status' => $status ?: null, 'tags' => $tagSlugs->isNotEmpty() ? $tagSlugs->implode(',') : null]) as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <label for="feed-q" class="sr-only">Tìm ý tưởng</label>
                <input id="feed-q" name="q" type="search" value="{{ $q }}" maxlength="80" placeholder="Tìm theo tiêu đề, vấn đề, giải pháp…" class="min-h-10 min-w-0 flex-1 rounded-2xl border border-line bg-paper-2 px-4 text-sm focus:border-coral-300">
                <x-ui.button type="submit" variant="secondary" size="md">🔍 Tìm</x-ui.button>
            </form>
            <div class="flex flex-wrap items-center gap-2">
                <span class="mr-1 text-xs font-semibold uppercase tracking-wide text-ink-faint">Lĩnh vực</span>
                @foreach ($allTags as $tag)
                    @php $selected = $tagSlugs->contains($tag->slug); @endphp
                    <a href="{{ $toggleTag($tag->slug) }}"
                       @if ($selected) aria-current="true" @endif
                       class="inline-flex min-h-9 items-center rounded-full px-3 py-1 text-xs font-medium transition {{ $selected ? 'bg-sprout-500 text-white' : 'bg-sprout-50 text-sprout-700 hover:bg-sprout-100' }}">
                        {{ $tag->name }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="mr-1 text-xs font-semibold uppercase tracking-wide text-ink-faint">Trạng thái</span>
                @foreach ($statusLabels as $value => $label)
                    @php
                        $params = $activeParams;
                        $params['status'] = $status === $value ? null : $value;
                    @endphp
                    <a href="{{ route('feed', array_filter($params, fn ($value) => $value !== null)) }}"
                       class="inline-flex min-h-9 items-center rounded-full px-3 py-1 text-xs font-medium transition {{ $status === $value ? 'bg-butter-500 text-white' : 'bg-butter-50 text-butter-700 hover:bg-butter-100' }}">
                        {{ $label }}
                    </a>
                @endforeach

                @if ($hasFilters)
                    <a href="{{ route('feed') }}" class="ml-auto inline-flex min-h-9 items-center rounded-full border border-line px-3 text-xs font-medium text-ink-soft hover:border-coral-300 hover:text-coral-700">
                        ✕ Xoá bộ lọc
                    </a>
                @endif
            </div>
        </div>
    </section>

    @if ($ideas->isNotEmpty())
        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($ideas as $idea)
                <x-ui.idea-card :idea="$idea" />
            @endforeach
        </div>

        @if ($ideas->hasMorePages())
            @php
                $nextParams = $activeParams;
                $nextParams['cursor'] = $ideas->nextCursor()?->encode();
            @endphp
            <div class="mt-8 text-center">
                <x-ui.button :href="route('feed', array_filter($nextParams, fn ($value) => $value !== null))" variant="secondary" size="lg">
                    Tải thêm ý tưởng
                </x-ui.button>
            </div>
        @endif
    @else
        <div class="mt-6">
            <x-ui.empty-state icon="🌾" :title="__('uom.feed.empty_title')" :description="__('uom.feed.empty_body')">
                @if ($hasFilters)
                    <x-ui.button :href="route('feed')" variant="secondary">Xoá bộ lọc</x-ui.button>
                @endif
                @auth
                    <x-ui.button :href="route('ideas.create')" variant="primary">Đăng ý tưởng đầu tiên</x-ui.button>
                @else
                    <x-ui.button :href="route('register')" variant="primary">Tham gia để đăng</x-ui.button>
                @endauth
            </x-ui.empty-state>
        </div>
    @endif
@endsection
