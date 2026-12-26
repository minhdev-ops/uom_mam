@extends('layouts.app')

@section('title', 'Tác giả đã gỡ bài — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-lg">
        <x-ui.empty-state icon="🍂" title="Tác giả đã gỡ bài" description="Bài viết này đã được tác giả gỡ xuống. Cây Fork vẫn được giữ nguyên để mọi người theo dõi tiếp.">
            <x-ui.button :href="route('ideas.tree', $idea->public_id.'-'.($idea->slug ?: 'y-tuong'))" variant="secondary">🌳 Xem cây Fork</x-ui.button>
            <x-ui.button :href="route('feed')" variant="primary">Về trang khám phá</x-ui.button>
        </x-ui.empty-state>
    </div>
@endsection
