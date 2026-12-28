@extends('layouts.app')

@section('title', 'Cài đặt — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wide text-coral-700">⚙️ Tài khoản</p>
            <h1 class="mt-1 text-2xl font-bold text-ink">Cài đặt</h1>
            <p class="mt-1 text-sm text-ink-soft">Thông báo email, mật khẩu và quyền riêng tư tài khoản của bạn.</p>
        </header>

        <nav aria-label="Tài khoản" class="flex flex-wrap gap-2">
            <a href="{{ route('profile.edit') }}" class="inline-flex min-h-10 items-center rounded-2xl border border-line bg-white px-4 py-2 text-sm font-semibold text-ink-soft hover:border-coral-200 hover:text-ink">Hồ sơ</a>
            <a href="{{ route('settings.edit') }}" aria-current="page" class="inline-flex min-h-10 items-center rounded-2xl bg-ink px-4 py-2 text-sm font-semibold text-white shadow-soft">Cài đặt</a>
        </nav>

        <section class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
            <h2 class="text-base font-bold text-ink">🔔 Thông báo email</h2>
            <p class="mt-1 text-sm text-ink-soft">Nhận email khi có người bình luận ý tưởng hoặc Fork bài của bạn.</p>
            <form method="POST" action="{{ route('settings.notifications') }}" class="mt-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="notify_email" value="0">
                <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-2xl bg-paper-2 p-4">
                    <input type="checkbox" name="notify_email" value="1" class="mt-1 h-4 w-4 rounded text-coral-500 focus:ring-coral-200" @checked($user->notify_email)>
                    <span>
                        <span class="block text-sm font-semibold text-ink">Gửi email thông báo cho tôi</span>
                        <span class="block text-xs text-ink-faint">Bỏ tích để tắt mọi email thông báo từ Ươm.</span>
                    </span>
                </label>
                <div class="mt-3 flex justify-end">
                    <x-ui.button type="submit" variant="primary" size="md">Lưu thông báo</x-ui.button>
                </div>
            </form>
        </section>

        <section class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
            <h2 class="text-base font-bold text-ink">🔑 Đổi mật khẩu</h2>
            @if ($user->isStaff())
                <p class="mt-2 rounded-2xl border border-coral-100 bg-coral-50 px-4 py-3 text-sm text-coral-700">
                    Tài khoản quản trị nên đổi mật khẩu tại
                    <a class="uom-link font-semibold" href="{{ route('mod.password.edit') }}">trang mật khẩu quản trị</a>
                    (yêu cầu mật khẩu mạnh hơn).
                </p>
            @endif
            @if ($user->password === null)
                <p class="mt-2 rounded-2xl bg-paper-2 px-4 py-3 text-sm text-ink-soft">
                    Tài khoản của bạn đăng nhập bằng Google nên chưa có mật khẩu để đổi.
                </p>
            @else
                <form method="POST" action="{{ route('settings.password') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')
                    <x-ui.field label="Mật khẩu hiện tại" name="current_password" :required="true">
                        <x-ui.input id="current_password" name="current_password" type="password" autocomplete="current-password" required />
                    </x-ui.field>
                    <x-ui.field label="Mật khẩu mới" name="password" :required="true" help="Ít nhất 8 ký tự.">
                        <x-ui.input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required />
                    </x-ui.field>
                    <x-ui.field label="Nhập lại mật khẩu mới" name="password_confirmation" :required="true">
                        <x-ui.input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required />
                    </x-ui.field>
                    <div class="flex justify-end">
                        <x-ui.button type="submit" variant="primary" size="md">Đổi mật khẩu</x-ui.button>
                    </div>
                </form>
            @endif
        </section>

        <section class="rounded-3xl border border-coral-200 bg-coral-50/60 p-5 shadow-soft sm:p-6">
            <h2 class="text-base font-bold text-coral-700">🗑️ Xoá tài khoản</h2>
            <p class="mt-1 text-sm leading-relaxed text-coral-700">
                Khi xoá tài khoản, tên hiển thị của bạn thành “Người dùng đã xóa”. Bài đăng, bình luận và cây Fork được giữ nguyên ẩn danh. Không thể hoàn tác.
            </p>
            <form method="POST" action="{{ route('settings.destroy') }}" class="mt-4 space-y-3" onsubmit="return confirm('Xoá tài khoản? Không thể hoàn tác.')">
                @csrf
                @method('DELETE')
                <x-ui.field label="Nhập mật khẩu để xác nhận" name="delete_password">
                    <x-ui.input id="delete_password" name="password" type="password" autocomplete="current-password" required />
                </x-ui.field>
                <label class="flex min-h-11 cursor-pointer items-start gap-2 text-sm text-coral-700">
                    <input type="checkbox" name="confirm_delete" value="1" class="mt-1 h-4 w-4 rounded border-coral-300 text-coral-600 focus:ring-coral-200" required>
                    <span>Tôi hiểu và muốn xoá tài khoản này.</span>
                </label>
                <x-ui.button type="submit" variant="danger" size="md">Xoá tài khoản vĩnh viễn</x-ui.button>
            </form>
        </section>
    </div>
@endsection
