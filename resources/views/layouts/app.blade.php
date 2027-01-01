<!DOCTYPE html>
<html lang="vi" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Ươm — Nơi ý tưởng thô được nảy mầm')</title>
    <meta name="description" content="@yield('meta_description', 'Ươm là nơi đăng ý tưởng thô, bỏ phiếu theo nhu cầu thật, phản biện và Fork thành phiên bản tốt hơn.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:title" content="@yield('title', 'Ươm — Nơi ý tưởng thô được nảy mầm')">
    <meta property="og:description" content="@yield('meta_description', 'Đăng ý tưởng thô, bỏ phiếu theo nhu cầu thật, phản biện và Fork thành phiên bản tốt hơn.')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    @if (is_file(public_path('images/og-default.png')))
        <meta property="og:image" content="@yield('og_image', asset('images/og-default.png'))">
    @endif
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    @hasSection('noindex')
        <meta name="robots" content="noindex">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh flex flex-col antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:shadow-soft">
        Bỏ qua tới nội dung chính
    </a>

    <header class="sticky top-0 z-40 border-b border-line/70 bg-paper/80 shadow-[0_1px_0_rgb(255_255_255/0.7)_inset] backdrop-blur-xl">
        <div class="uom-container flex h-16 items-center gap-3">
            <a href="{{ route('feed') }}" class="flex items-center gap-2 rounded-2xl px-1 py-1 text-lg font-bold tracking-tight text-ink hover:text-coral-600">
                <span aria-hidden="true" class="grid h-9 w-9 place-items-center rounded-2xl bg-sprout-100 text-xl">🌱</span>
                <span>Ươm</span>
            </a>

            <nav aria-label="Điều hướng chính" class="ml-auto flex items-center gap-1 sm:gap-2">
                <a href="{{ route('feed') }}" class="hidden rounded-xl px-3 py-2 text-sm font-medium text-ink-soft hover:bg-coral-50 hover:text-ink sm:inline-flex">Khám phá</a>
                <a href="{{ route('showcases.index') }}" class="rounded-xl px-2.5 py-2 text-sm font-medium text-ink-soft hover:bg-coral-50 hover:text-ink sm:px-3">Trưng bày</a>

                @auth
                    <a href="{{ route('ideas.create') }}" aria-label="Đăng ý tưởng" class="inline-flex min-h-10 items-center gap-1.5 rounded-2xl bg-coral-600 px-3.5 py-2 text-sm font-semibold text-white shadow-soft transition hover:bg-coral-700 active:scale-[0.98]">
                        <span aria-hidden="true">💡</span><span class="hidden sm:inline">Đăng ý tưởng</span>
                    </a>
                    @if (config('uom.require_phone_otp') && auth()->user()->phone_verified_at === null)
                        <a href="{{ route('phone.notice') }}" class="hidden rounded-xl bg-butter-50 px-3 py-2 text-xs font-semibold text-butter-700 hover:bg-butter-100 sm:inline-flex">
                            ☎️ Xác minh SĐT
                        </a>
                    @endif
                    @if (auth()->user()->isStaff())
                        <a href="{{ route('mod.index') }}" class="hidden rounded-xl px-3 py-2 text-sm font-medium text-ink-soft hover:bg-coral-50 sm:inline-flex">Kiểm duyệt</a>
                        <a href="{{ \Filament\Facades\Filament::getUrl() }}" class="hidden rounded-xl px-3 py-2 text-sm font-medium text-ink-soft hover:bg-coral-50 md:inline-flex">Quản trị</a>
                    @endif
                    <details class="relative">
                        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-2xl border border-line bg-paper-2 px-2 py-1.5 text-sm font-medium hover:border-coral-200">
                            <x-ui.avatar :name="auth()->user()->name" size="sm" />
                            <span class="hidden max-w-28 truncate sm:inline">{{ auth()->user()->name }}</span>
                            <span aria-hidden="true" class="text-ink-faint">▾</span>
                        </summary>
                        <div class="absolute right-0 z-50 mt-2 w-56 rounded-2xl border border-line bg-white p-2 shadow-pop">
                            <div class="px-3 py-2 text-xs text-ink-faint">{{ '@'.auth()->user()->username }} · {{ auth()->user()->role->label() }}</div>
                            <a href="{{ route('showcases.index') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-coral-50 sm:hidden">🎨 Trưng bày</a>
                            <a href="{{ route('ideas.mine') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-coral-50">🌱 Ý tưởng của tôi</a>
                            <a href="{{ route('profile.edit') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-coral-50">👤 Hồ sơ của tôi</a>
                            <a href="{{ route('settings.edit') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-coral-50">⚙️ Cài đặt</a>
                            @if (auth()->user()->isStaff())
                                <a href="{{ route('mod.index') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-coral-50 sm:hidden">Kiểm duyệt</a>
                                <a href="{{ \Filament\Facades\Filament::getUrl() }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-coral-50 md:hidden">Quản trị</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full rounded-xl px-3 py-2 text-left text-sm text-coral-700 hover:bg-coral-50">Đăng xuất</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="inline-flex min-h-10 items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-soft hover:bg-coral-50 hover:text-ink">Đăng nhập</a>
                    <a href="{{ route('register') }}" class="inline-flex min-h-10 items-center rounded-2xl bg-coral-600 px-4 py-2 text-sm font-semibold text-white shadow-soft transition hover:bg-coral-700 active:scale-[0.98]">Tham gia</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main" class="relative flex-1 py-6 sm:py-8">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 hidden select-none overflow-hidden min-[1400px]:block">
            <span class="uom-sprig uom-float left-[2.5%] top-[18%] text-5xl">🌿</span>
            <span class="uom-sprig right-[2.5%] top-[24%] text-5xl [animation-delay:-2s]">🌱</span>
            <span class="uom-sprig left-[3.5%] top-[58%] text-4xl [animation-delay:-4s]">🍃</span>
            <span class="uom-sprig right-[3.5%] top-[66%] text-4xl [animation-delay:-1s]">🌼</span>
            <span class="uom-sprig left-[6%] top-[40%] text-2xl opacity-40 [animation-delay:-3s]">✨</span>
            <span class="uom-sprig right-[6%] top-[46%] text-2xl opacity-40 [animation-delay:-5s]">✨</span>
        </div>

        <div class="uom-container relative">
            @auth
                @if (! auth()->user()->hasVerifiedEmail())
                    <div class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-butter-100 bg-butter-50 px-4 py-3 text-sm text-butter-700" role="alert">
                        <span>✉️ Tài khoản chưa xác minh email. Mở link trong email để bỏ phiếu, bình luận và đăng ý tưởng.</span>
                        <a href="{{ route('verification.notice') }}" class="uom-link font-semibold">Xác minh / gửi lại email →</a>
                    </div>
                @endif
            @endauth
            @if (session('status'))
                <x-ui.alert variant="success" class="mb-5">{{ session('status') }}</x-ui.alert>
            @endif

            @if ($errors->any())
                <x-ui.alert variant="error" class="mb-5">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="mt-10 border-t border-line/80 py-6 text-center text-xs text-ink-faint">
        <div class="uom-container space-y-2">
            <nav aria-label="Chân trang" class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs">
                <a class="uom-link" href="{{ route('feed') }}">Khám phá</a>
                <a class="uom-link" href="{{ route('showcases.index') }}">Trưng bày</a>
                @auth
                    <a class="uom-link" href="{{ route('ideas.mine') }}">Ý tưởng của tôi</a>
                @else
                    <a class="uom-link" href="{{ route('login') }}">Đăng nhập</a>
                    <a class="uom-link" href="{{ route('register') }}">Tham gia</a>
                @endauth
            </nav>
            <p>🌱 Ươm — đăng ý tưởng thô, đánh giá theo nhu cầu thật, phản biện và Fork thành phiên bản tốt hơn.</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
