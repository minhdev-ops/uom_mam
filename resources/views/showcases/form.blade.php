@extends('layouts.app')

@php
    /** @var \App\Models\Showcase $showcase */
    $editing = $showcase->exists;
@endphp

@section('title', $editing ? 'Sửa sản phẩm trưng bày — Ươm' : 'Trưng bày sản phẩm — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-2xl">
        <header class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-berry-700">✨ Trưng bày sản phẩm</p>
            <h1 class="mt-1 text-2xl font-bold text-ink">{{ $editing ? '✏️ Sửa sản phẩm trưng bày' : '🚀 Trưng bày sản phẩm của bạn' }}</h1>
            <p class="mt-1 text-sm leading-relaxed text-ink-soft">
                Khoe sản phẩm web, ứng dụng di động của bạn với cộng đồng: dán link + tối đa 4 ảnh chụp màn hình (jpg, png, webp; mỗi ảnh ≤ 2MB).
            </p>
        </header>

        <form method="POST"
              action="{{ $editing ? route('showcases.update', $showcase) : route('showcases.store') }}"
              enctype="multipart/form-data"
              class="space-y-5 rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            <x-ui.field label="Tiêu đề sản phẩm" name="title" :required="true" help="10–100 ký tự, nói rõ sản phẩm làm gì.">
                <x-ui.input id="title" name="title" type="text" :value="old('title', $showcase->title)" minlength="10" maxlength="100" required placeholder="Ví dụ: Ứng dụng nhắc uống nước cho sinh viên" />
            </x-ui.field>

            <x-ui.field label="Mô tả" name="description" :required="true" help="50–1.000 ký tự: giải quyết gì, dùng thế nào, điều gì đáng chú ý.">
                <x-ui.textarea id="description" name="description" rows="5" minlength="50" maxlength="1000" required>{{ old('description', $showcase->description) }}</x-ui.textarea>
            </x-ui.field>

            <x-ui.field label="Nền tảng" name="platform" :required="true">
                <select id="platform" name="platform" required class="w-full rounded-2xl border border-line bg-paper-2 px-4 py-3 text-base text-ink focus:border-coral-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-coral-100">
                    @foreach ($platforms as $key => $label)
                        <option value="{{ $key }}" @selected(old('platform', $showcase->platform) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-ui.field>

            <x-ui.field label="Link sản phẩm" name="url" :required="true" help="Bắt đầu bằng https:// — website, App Store, Google Play, GitHub…">
                <x-ui.input id="url" name="url" type="url" :value="old('url', $showcase->url)" maxlength="500" required placeholder="https://…" />
            </x-ui.field>

            @if ($editing && $showcase->screenshots->isNotEmpty())
                <fieldset>
                    <legend class="mb-2 text-sm font-semibold text-ink">Ảnh hiện có <span class="text-xs font-normal text-ink-faint">(tích để bỏ ảnh muốn xoá)</span></legend>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($showcase->screenshots as $shot)
                            <label class="relative block cursor-pointer overflow-hidden rounded-2xl border border-line bg-paper-2">
                                <img src="{{ $shot->url() }}" alt="Ảnh {{ $loop->iteration }}" class="aspect-[4/3] w-full object-cover">
                                <span class="absolute inset-x-0 bottom-0 flex items-center gap-1.5 bg-white/90 px-2 py-1 text-xs">
                                    <input type="checkbox" name="remove_screenshots[]" value="{{ $shot->id }}" class="h-4 w-4 rounded text-coral-500" @checked(in_array($shot->id, old('remove_screenshots', [])))>
                                    Xoá ảnh
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            <x-ui.field :label="$editing ? 'Thêm ảnh chụp màn hình' : 'Ảnh chụp màn hình'" name="screenshots" :help="'Tối đa 4 ảnh, mỗi ảnh ≤ 2MB (jpg, png, webp). Ảnh đầu tiên làm ảnh bìa.'">
                <input id="screenshots" name="screenshots[]" type="file" accept="image/jpeg,image/png,image/webp" multiple
                       class="block w-full rounded-2xl border border-line bg-paper-2 px-4 py-3 text-sm text-ink file:mr-3 file:rounded-xl file:border-0 file:bg-coral-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-coral-700 hover:file:bg-coral-100">
                @error('screenshots')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
                @error('screenshots.*')
                    <span class="mt-1 block text-xs text-coral-700">{{ $message }}</span>
                @enderror
            </x-ui.field>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <a href="{{ $editing ? $showcase->pageUrl() : route('showcases.index') }}" class="uom-link text-sm">← Huỷ</a>
                <x-ui.button type="submit" variant="primary" size="lg">{{ $editing ? 'Lưu thay đổi' : '🚀 Đăng lên trưng bày' }}</x-ui.button>
            </div>
        </form>
    </div>
@endsection
