@extends('layouts.app')

@section('title', 'Hồ sơ của tôi — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-2xl">
        <header class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-sprout-700">👤 Tài khoản</p>
            <h1 class="mt-1 text-2xl font-bold text-ink">Hồ sơ của tôi</h1>
            <p class="mt-1 text-sm text-ink-soft">Tên và tên đăng nhập hiện trên bài đăng, bình luận và trang trưng bày của bạn.</p>
        </header>

        <nav aria-label="Tài khoản" class="mb-5 flex flex-wrap gap-2">
            <a href="{{ route('profile.edit') }}" aria-current="page" class="inline-flex min-h-10 items-center rounded-2xl bg-ink px-4 py-2 text-sm font-semibold text-white shadow-soft">Hồ sơ</a>
            <a href="{{ route('ideas.mine') }}" class="inline-flex min-h-10 items-center rounded-2xl border border-line bg-white px-4 py-2 text-sm font-semibold text-ink-soft hover:border-coral-200 hover:text-ink">Ý tưởng của tôi</a>
            <a href="{{ route('settings.edit') }}" class="inline-flex min-h-10 items-center rounded-2xl border border-line bg-white px-4 py-2 text-sm font-semibold text-ink-soft hover:border-coral-200 hover:text-ink">Cài đặt</a>
        </nav>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4 rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
            @csrf
            @method('PATCH')

            <div class="flex items-center gap-3 rounded-2xl bg-paper-2 p-4">
                <x-ui.avatar :name="old('name', $user->name)" size="lg" />
                <div class="min-w-0">
                    <p class="truncate font-bold text-ink">{{ $user->name }}</p>
                    <p class="truncate text-xs text-ink-faint">{{ $user->email }}</p>
                </div>
            </div>

            <x-ui.field label="Tên hiển thị" name="name" :required="true" help="2–60 ký tự.">
                <x-ui.input id="name" name="name" type="text" :value="old('name', $user->name)" minlength="2" maxlength="60" required />
            </x-ui.field>

            <x-ui.field label="Tên đăng nhập" name="username" :required="true" help="Chữ thường, số và dấu gạch dưới; 3–30 ký tự.">
                <x-ui.input id="username" name="username" type="text" :value="old('username', $user->username)" autocapitalize="none" spellcheck="false" minlength="3" maxlength="30" required />
            </x-ui.field>

            <x-ui.field label="Giới thiệu ngắn" name="bio" help="Không bắt buộc, tối đa 300 ký tự.">
                <x-ui.textarea id="bio" name="bio" rows="3" maxlength="300" placeholder="Bạn đang làm gì, thích lĩnh vực gì…">{{ old('bio', $user->bio) }}</x-ui.textarea>
            </x-ui.field>

            <div class="flex justify-end">
                <x-ui.button type="submit" variant="primary" size="lg">Lưu hồ sơ</x-ui.button>
            </div>
        </form>
    </div>
@endsection
