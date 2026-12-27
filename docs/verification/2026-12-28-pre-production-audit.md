# Kiểm toán trước production — 28/12/2026

4 subagent audit song song: bảo mật, đúng đắn/dữ liệu, vận hành production, frontend/UX/a11y.

## Đã sửa

### Bảo mật
- Mod bị khoá không còn vào `/mod` hay gọi `markDuplicate`/`lockComments` (policy + ModController).
- Google OAuth không tự liên kết email chưa xác minh (chống pre-hijack).
- Ẩn danh: username tác giả bài cha không lộ ở trang bài/Fork; mail ForkPublished dùng "Một người dùng ẩn danh" khi bài Fork ẩn danh.
- Xoá tài khoản: đổi `remember_token` + xoá session DB của user; đổi/reset mật khẩu cũng đổi `remember_token`.
- Bị khoá không ghi được: `ChangeProgress`, `PublishFork`, route `progress` kiểm `canWrite()`.
- OTP: mặc định không ghi mã vào log (`PHONE_OTP_LOG_CODE=false`).
- Password reset: không lộ email tồn tại + throttle.
- Báo cáo chỉ nhắm nội dung đang hiển thị (published/hidden/visible comment/showcase).
- Mod routes yêu cầu `verified`.
- Security headers middleware (nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, HSTS khi HTTPS); TrustProxies; force HTTPS ở production.
- Showcase: validate `remove_screenshots`, đếm đúng ảnh sở hữu.
- Comment: trim trước khi min:10; không trả lời bình luận ẩn/đã xoá; chủ không xoá cứng bình luận bị ẩn.

### Đúng đắn / dữ liệu
- Gửi lại bài sau khi bị trả về: revision upsert (không còn 500 unique), chỉ coi lỗi unique `ideas_no_repost` là trùng bài.
- Fork: tìm nháp theo `(parent, forked_by)` mọi trạng thái → báo lỗi thân thiện thay vì 500 `one_fork_draft`; revision upsert.
- Approve/Reject: khoá dòng `FOR UPDATE` + update có điều kiện `state=pending`; duyệt trùng bài → DomainException thay vì 500; `fork_count` không tăng đôi.
- Restore chỉ từ `hidden`; đồng bộ `idea_forks.published_at`; xoá bài đã publish giảm `fork_count` bài cha.
- Sửa bài đã published: tăng `content_version` + snapshot revision; không cho xoá link sản phẩm khi `shipped`; bắt lỗi unique/check → thông báo thân thiện.
- Hot score chỉ tính Fork có bài con `published`.
- Register/Profile/Google: chuẩn hoá chữ thường trước validate + bắt race unique.
- Filament approve/reject bắt DomainException → notification.

### Vận hành production
- `.github/workflows/deploy.yml` viết lại cho Laravel (test Postgres → build Vite → rsync → composer --no-dev → migrate → cache → health check).
- `deploy/nginx-site.conf`, `deploy/docker-compose.yml`, `docs/RUNBOOK.md`, `README.md` viết lại đúng stack Laravel/Postgres/PHP-FPM.
- Seeder: tài khoản mẫu chỉ tạo ở local/development/testing (bỏ hẳn ở production).
- `.env.example` đầy đủ (pgsql, OTP, Google, locale vi).
- `composer.json`: php ^8.4 + ext-intl + ext-pdo_pgsql; `composer audit` sạch; Carbon đã nâng bản vá.
- Migration `reports_status_created` index cho hàng đợi báo cáo.
- `public/robots.txt` thêm Sitemap; og:image chỉ xuất khi file tồn tại.

### Frontend / UX / a11y
- Autosave gửi `autosave=1` + kiểm tra JSON: sửa lỗi mất lần lưu thứ 2 và cập nhật `lock_version`; `IdeaController::update` trả JsonResponse hợp lệ.
- Mobile: thêm link "Trưng bày" vào dropdown tài khoản; nút "Đăng ý tưởng" có `aria-label`.
- Contrast: `ink-faint` tối hơn (#746467); nút primary `coral-600`.
- `break-words` cho H1 tên bài/showcase; card `min-w-0` + `break-words`; badge Fork truncate.
- `lang/vi/validation.php` — thông báo lỗi tiếng Việt.
- aria-label cho select/textarea báo cáo, bình luận, ô lý do mod.
- `noindex` cho bài `pending`; banner lý do trả bài không còn lồng trong `<p>`.
- Heading: card dùng `h2`; `aria-pressed` trên link → `aria-current`.
- Tôn trọng `prefers-reduced-motion` cho transform.
- Lỗi rò output buffer (`@section('noindex')` không đóng) đã sửa → hết test risky.

## Bằng chứng
- `php8.4 artisan test`: **64 passed (222 assertions)** — thêm `IdeaModerationTest` (8), `ProfileSettingsTest` (8), `PreProductionFixesTest` (8).
- `composer audit`: No security vulnerability advisories. `npm audit --omit=dev`: 0 vulnerabilities.
- Playwright: autosave 2 lần liên tiếp lưu đúng (`lock_version` 0→2), link Trưng bày hiện trên mobile, không tràn ngang 390px.
- `php8.4 artisan route:cache` + `config:cache` OK.

## Còn cần làm khi lên server thật (không làm được ở local)
- Tạo `.env` production (APP_ENV=production, APP_DEBUG=false, HTTPS, SESSION_SECURE_COOKIE=true, SMTP thật, key mới) — xem `docs/RUNBOOK.md`.
- Rotate mật khẩu Postgres dev (`uom_secret_dev` còn trong `phpunit.xml` cho test local; dùng secret khác ở production).
- Cấu hình cron `schedule:run` + `queue:work` trên server.
- Nếu bật `REQUIRE_PHONE_OTP=true` cần SMS gateway thật.
- Ảnh `public/images/og-default.png` chưa có (og:image bị bỏ qua cho tới khi thêm).
- Pint style chưa chạy toàn bộ (không chặn chức năng).
