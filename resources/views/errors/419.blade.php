@extends('layouts.app')

@section('title', 'Phiên đã hết hạn — Ươm')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-ui.empty-state icon="⏳" title="Phiên đã hết hạn" description="Bạn ở trang này khá lâu rồi. Tải lại trang và thao tác lại nhé.">
            <x-ui.button :href="url()->current()" variant="primary">Tải lại trang</x-ui.button>
        </x-ui.empty-state>
    </div>
@endsection
