@extends('layouts.app')

@section('title', 'Quên mật khẩu — Ươm')

@section('content')
    <x-auth-layout heading="Quên mật khẩu" lead="Nhập email đã đăng ký, chúng tôi gửi link để bạn đặt lại mật khẩu.">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
            @csrf

            <x-ui.field label="Email" name="email" :required="true">
                <x-ui.input id="email" name="email" type="email" :value="old('email')" autocomplete="email" required autofocus />
                @error('email')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <x-ui.button type="submit" variant="primary" size="lg" class="w-full">Gửi link đặt lại</x-ui.button>
        </form>

        <p class="mt-5 text-center text-sm text-ink-soft">
            Nhớ ra rồi?
            <a href="{{ route('login') }}" class="uom-link">Đăng nhập</a>
        </p>
    </x-auth-layout>
@endsection
