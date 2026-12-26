@props(['heading', 'lead' => null])

<div class="uom-container">
    <div class="mx-auto grid max-w-5xl gap-6 md:grid-cols-2 md:items-stretch">
        <aside class="uom-dots hidden flex-col justify-between rounded-3xl border border-coral-100 bg-gradient-to-br from-sprout-50 via-paper-2 to-coral-50 p-8 md:flex">
            <div class="flex items-center gap-2 text-lg font-bold text-ink">
                <span aria-hidden="true" class="grid h-9 w-9 place-items-center rounded-2xl bg-white text-xl shadow-soft">🌱</span>
                <span>Ươm</span>
            </div>

            <div class="space-y-3">
                <p class="text-2xl font-bold leading-snug text-ink">Gieo một hạt ý tưởng, nuôi nó thành sản phẩm thật.</p>
                <p class="text-sm leading-relaxed text-ink-soft">
                    Đăng ý tưởng thô, bỏ phiếu theo nhu cầu thật, phản biện bằng góp ý và lỗ hổng, rồi Fork thành phiên bản tốt hơn.
                </p>
            </div>

            <ul class="space-y-2 text-sm text-ink-soft">
                <li>🙋 Nhu cầu thật từ người dùng</li>
                <li>🛠️ Kiểm tra khả thi trước khi làm</li>
                <li>🌿 Phát triển tiếp bằng Fork</li>
            </ul>
        </aside>

        <div class="rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-7">
            <div class="mb-5">
                <h1 class="text-xl font-bold text-ink sm:text-2xl">{{ $heading }}</h1>
                @if ($lead)
                    <p class="mt-1 text-sm leading-relaxed text-ink-soft">{{ $lead }}</p>
                @endif
            </div>

            {{ $slot }}
        </div>
    </div>
</div>
