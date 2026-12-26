@extends('layouts.app')

@section('title', 'Đăng ký — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <x-auth-layout heading="Tạo tài khoản" lead="Tham gia để đăng ý tưởng, bỏ phiếu và phản biện.">
        <form method="POST" action="{{ route('register') }}" class="space-y-4" novalidate>
            @csrf

            <div class="hidden" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" value="">
            </div>

            <x-ui.field label="Tên hiển thị" name="name" :required="true">
                <x-ui.input id="name" name="name" type="text" :value="old('name')" autocomplete="name" required autofocus />
                @error('name')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <x-ui.field label="Tên đăng nhập" name="username" :required="true" help="Chữ thường, số và dấu gạch dưới; từ 3 đến 30 ký tự.">
                <x-ui.input id="username" name="username" type="text" :value="old('username')" autocomplete="username" autocapitalize="none" spellcheck="false" required />
                @error('username')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <x-ui.field label="Email" name="email" :required="true">
                <x-ui.input id="email" name="email" type="email" :value="old('email')" autocomplete="email" required />
                @error('email')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <x-ui.field label="Mật khẩu" name="password" :required="true" help="Ít nhất 8 ký tự.">
                <x-ui.input id="password" name="password" type="password" autocomplete="new-password" required />
                @error('password')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <x-ui.field label="Nhập lại mật khẩu" name="password_confirmation" :required="true">
                <x-ui.input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required />
            </x-ui.field>

            <x-ui.button type="submit" variant="primary" size="lg" class="w-full">Tạo tài khoản</x-ui.button>

            <div class="flex items-center gap-3 text-xs text-ink-faint">
                <span class="h-px flex-1 bg-line"></span> hoặc <span class="h-px flex-1 bg-line"></span>
            </div>

            <a href="{{ route('auth.google') }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-2xl border border-line bg-white px-4 py-2 text-sm font-semibold text-ink hover:border-coral-200 hover:bg-coral-50">
                <span aria-hidden="true">🔵</span> Đăng ký bằng Google
            </a>
        </form>

        <p class="mt-5 text-center text-sm text-ink-soft">
            Đã có tài khoản?
            <a href="{{ route('login') }}" class="uom-link">Đăng nhập</a>
        </p>
    </x-auth-layout>
@endsection
