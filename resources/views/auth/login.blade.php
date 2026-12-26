@extends('layouts.app')

@section('title', 'Đăng nhập — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <x-auth-layout heading="Chào mừng trở lại" lead="Đăng nhập để bỏ phiếu, phản biện và phát triển tiếp ý tưởng.">
        <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
            @csrf

            <x-ui.field label="Email" name="email" :required="true">
                <x-ui.input id="email" name="email" type="email" :value="old('email')" autocomplete="email" required autofocus />
                @error('email')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <x-ui.field label="Mật khẩu" name="password" :required="true">
                <x-ui.input id="password" name="password" type="password" autocomplete="current-password" required />
                @error('password')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <div class="flex items-center justify-between gap-3">
                <label class="inline-flex min-h-10 items-center gap-2 text-sm text-ink-soft">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-line text-coral-500 focus:ring-coral-200">
                    Ghi nhớ đăng nhập
                </label>
                <a href="{{ route('password.request') }}" class="uom-link text-sm">Quên mật khẩu?</a>
            </div>

            <x-ui.button type="submit" variant="primary" size="lg" class="w-full">Đăng nhập</x-ui.button>

            <div class="flex items-center gap-3 text-xs text-ink-faint">
                <span class="h-px flex-1 bg-line"></span> hoặc <span class="h-px flex-1 bg-line"></span>
            </div>

            <a href="{{ route('auth.google') }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-2xl border border-line bg-white px-4 py-2 text-sm font-semibold text-ink hover:border-coral-200 hover:bg-coral-50">
                <span aria-hidden="true">🔵</span> Đăng nhập bằng Google
            </a>
        </form>

        <p class="mt-5 text-center text-sm text-ink-soft">
            Chưa có tài khoản?
            <a href="{{ route('register') }}" class="uom-link">Tham gia</a>
        </p>
    </x-auth-layout>
@endsection
