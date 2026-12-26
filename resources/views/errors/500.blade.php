@extends('layouts.app')

@section('title', 'Gặp sự cố — Ươm')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-ui.empty-state icon="🛠️" title="Hệ thống đang gặp sự cố" description="Có gì đó chưa ổn ở phía chúng tôi. Bạn thử lại sau ít phút nhé.">
            <x-ui.button :href="route('feed')" variant="primary">Về trang khám phá</x-ui.button>
        </x-ui.empty-state>
    </div>
@endsection
