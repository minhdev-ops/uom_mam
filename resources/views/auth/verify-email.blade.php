@extends('layouts.app')

@section('title', 'Xác minh email — Ươm')

@section('content')
    <x-auth-layout heading="Kiểm tra hộp thư của bạn" lead="Chúng tôi đã gửi một email xác minh. Mở link trong email để kích hoạt tài khoản.">
        <div class="space-y-4">
            <p class="rounded-2xl border border-butter-100 bg-butter-50 px-4 py-3 text-sm text-butter-700">
                Chưa thấy email? Kiểm tra mục Spam hoặc bấm gửi lại bên dưới.
            </p>

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <x-ui.button type="submit" variant="primary" size="lg" class="w-full">Gửi lại email xác minh</x-ui.button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-ui.button type="submit" variant="ghost" size="md" class="w-full">Đăng xuất</x-ui.button>
            </form>
        </div>
    </x-auth-layout>
@endsection
