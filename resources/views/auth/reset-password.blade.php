@extends('layouts.app')

@section('title', 'Đặt lại mật khẩu — Ươm')

@section('content')
    <x-auth-layout heading="Đặt lại mật khẩu" lead="Chọn mật khẩu mới cho tài khoản của bạn.">
        <form method="POST" action="{{ route('password.store') }}" class="space-y-4" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-ui.field label="Email" name="email" :required="true">
                <x-ui.input id="email" name="email" type="email" :value="old('email', $email)" autocomplete="email" required />
                @error('email')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <x-ui.field label="Mật khẩu mới" name="password" :required="true" help="Ít nhất 8 ký tự.">
                <x-ui.input id="password" name="password" type="password" autocomplete="new-password" required autofocus />
                @error('password')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <x-ui.field label="Nhập lại mật khẩu mới" name="password_confirmation" :required="true">
                <x-ui.input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required />
            </x-ui.field>

            <x-ui.button type="submit" variant="primary" size="lg" class="w-full">Lưu mật khẩu mới</x-ui.button>
        </form>
    </x-auth-layout>
@endsection
