@extends('layouts.app')

@section('title', 'Không có quyền — Ươm')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-ui.empty-state icon="🙅" title="Bạn không có quyền làm việc này" description="Tài khoản của bạn chưa được phép thực hiện thao tác đó. Kiểm tra lại bạn đã đăng nhập đúng tài khoản chưa nhé.">
            <x-ui.button :href="route('feed')" variant="primary">Về trang khám phá</x-ui.button>
        </x-ui.empty-state>
    </div>
@endsection
