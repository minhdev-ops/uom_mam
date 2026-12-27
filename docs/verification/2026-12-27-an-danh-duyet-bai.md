# Ẩn danh + duyệt bài trước khi đăng — 27/12/2026

## Đã làm
- `ideas.is_anonymous` (mặc định false) + `authorLabel()` → card, trang bài, cây Fork hiện "Ẩn danh"; username bị ẩn; kiểm duyệt viên vẫn thấy tác giả thật.
- State mới `pending`: bấm "Gửi duyệt" (`PublishIdea`/`PublishFork`) → bài sang `pending`, khoá sửa (SaveIdeaContent chặn, form disable), `published_at`/`fork_count` chỉ ghi khi được duyệt.
- `ApproveIdea` / `RejectIdea`: duyệt → `published` (+ cập nhật `idea_forks.published_at`, tăng `fork_count` bài cha, gửi mail `ForkPublished` theo `notify_email`); trả bài → về `draft` kèm lý do, tác giả thấy banner lý do trong trang soạn.
- Hàng chờ duyệt ở `/mod`, action Duyệt/Trả bài trong Filament `IdeaResource`, widget "Chờ duyệt".
- Hồ sơ/Cài đặt: `/ho-so`, `/cai-dat` (thông báo email, đổi mật khẩu, xoá tài khoản = ẩn danh hoá BR-A4). Bio hiện ở trang bài khi không ẩn danh.
- Bố cục thu hẹp: container 60rem, `@yield('content')` vào trong container, bỏ container lồng ở auth-layout.

## Bằng chứng
- `php8.4 artisan test`: 55 passed (194 assertions) — thêm `IdeaModerationTest` (8 test) + `ProfileSettingsTest` (8 test).
- Playwright (ảnh trong `docs/verification/screens/`): `compose-anonymous.png`, `idea-pending.png`, `mod-pending-queue.png`, `feed-anonymous.png` (card hiện "Ẩn danh", không lộ tên), `compose-rejected.png` (banner lý do trả bài), `idea-author-bio.png` (bio hiện ở trang bài), `profile-edit.png`, `settings.png`.
- Container width 960px ở 1440px viewport; không tràn ngang ở 390px/1440px; không lỗi console.

## Ghi chú
- Bài cũ trong DB (seed) vẫn `published` trực tiếp — luồng duyệt chỉ áp dụng cho bài gửi mới.
- Thông báo cho tác giả khi bị trả bài hiện qua banner trong trang soạn; chưa gửi email.
