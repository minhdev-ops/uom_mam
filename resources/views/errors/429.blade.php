@extends('layouts.app')

@section('title', 'Thao tác quá nhanh — Ươm')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-ui.empty-state icon="🐢" title="Bạn thao tác hơi nhanh" description="Hệ thống cần bạn chờ một chút để tránh spam. Nội dung đang soạn vẫn được giữ nguyên.">
            <x-ui.button :href="url()->current()" variant="primary">Thử lại</x-ui.button>
        </x-ui.empty-state>
    </div>
@endsection
