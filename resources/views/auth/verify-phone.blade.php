@extends('layouts.app')

@section('title', 'Xác minh số điện thoại — Ươm')

@section('content')
    <x-auth-layout heading="Xác minh số điện thoại" lead="Theo quy định, bạn cần xác minh số điện thoại trước khi đăng ý tưởng, bình luận hoặc bỏ phiếu.">
        <div class="space-y-5">
            <form method="POST" action="{{ route('phone.send') }}" class="space-y-3">
                @csrf
                <x-ui.field label="Số điện thoại" name="phone" :required="true" help="Số di động Việt Nam 10 số, ví dụ 0912345678.">
                    <x-ui.input id="phone" name="phone" type="tel" :value="old('phone')" autocomplete="tel" inputmode="tel" maxlength="20" required />
                    @error('phone')
                        <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                    @enderror
                </x-ui.field>
                <x-ui.button type="submit" variant="secondary" size="md" class="w-full">Gửi mã xác minh</x-ui.button>
            </form>

            <form method="POST" action="{{ route('phone.verify') }}" class="space-y-3">
                @csrf
                <x-ui.field label="Mã xác minh (6 chữ số)" name="code" :required="true">
                    <x-ui.input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required />
                    @error('code')
                        <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                    @enderror
                </x-ui.field>
                <x-ui.button type="submit" variant="primary" size="lg" class="w-full">Xác minh</x-ui.button>
            </form>
        </div>
    </x-auth-layout>
@endsection
