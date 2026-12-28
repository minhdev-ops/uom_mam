@extends('layouts.app')

@section('title', 'Mật khẩu quản trị — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wide text-coral-700">🛡️ Bảo mật</p>
            <h1 class="mt-1 text-2xl font-bold text-ink">Mật khẩu quản trị</h1>
            <p class="mt-1 text-sm text-ink-soft">
                Tài khoản kiểm duyệt viên và quản trị viên dùng mật khẩu mạnh: từ 12 ký tự, có chữ hoa, chữ thường và chữ số.
            </p>
        </header>

        <nav aria-label="Khu vực kiểm duyệt" class="flex flex-wrap gap-2">
            <a href="{{ route('mod.index') }}" class="inline-flex min-h-10 items-center rounded-2xl border border-line bg-white px-4 py-2 text-sm font-semibold text-ink-soft hover:border-coral-200 hover:text-ink">← Hàng đợi kiểm duyệt</a>
        </nav>

        <section class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
            @if ($user->password === null)
                <p class="rounded-2xl bg-paper-2 px-4 py-3 text-sm text-ink-soft">
                    Tài khoản này đăng nhập bằng Google nên chưa có mật khẩu. Tạo mật khẩu trước khi dùng khu vực quản trị.
                </p>
            @else
                <form method="POST" action="{{ route('mod.password.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <x-ui.field label="Mật khẩu hiện tại" name="current_password" :required="true">
                        <x-ui.input id="current_password" name="current_password" type="password" autocomplete="current-password" required />
                    </x-ui.field>

                    <x-ui.field label="Mật khẩu mới" name="password" :required="true" help="Từ 12 ký tự, có chữ hoa, chữ thường và chữ số.">
                        <x-ui.input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required />
                    </x-ui.field>

                    <x-ui.field label="Nhập lại mật khẩu mới" name="password_confirmation" :required="true">
                        <x-ui.input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required />
                    </x-ui.field>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-ink-faint">
                            Đổi mật khẩu sẽ đăng xuất mọi phiên khác của tài khoản này.
                        </p>
                        <x-ui.button type="submit" variant="primary" size="md">Đổi mật khẩu quản trị</x-ui.button>
                    </div>
                </form>
            @endif
        </section>

        <section class="rounded-3xl border border-line bg-paper-2 p-5 text-sm text-ink-soft">
            <h2 class="text-sm font-bold text-ink">Quy tắc bảo mật quản trị</h2>
            <ul class="mt-2 space-y-1.5 pl-5 list-disc">
                <li>Không dùng lại mật khẩu của email hay dịch vụ khác.</li>
                <li>Đổi mật khẩu ngay nếu nghi ngờ bị lộ; hệ thống nhắc đổi sau 180 ngày.</li>
                <li>Không chia sẻ đường dẫn quản trị hay mật khẩu qua chat, email công khai.</li>
            </ul>
        </section>
    </div>
@endsection
