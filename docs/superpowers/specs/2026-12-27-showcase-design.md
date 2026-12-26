# Design — Trưng bày sản phẩm (showcase) 2026-12-27

## Mục tiêu
Thành viên đăng sản phẩm đã làm được (web / mobile / khác) kèm link và tối đa 4 ảnh chụp màn hình để cộng đồng xem; mod ẩn/khôi phục; báo cáo.

## Quyết định
- Entity riêng: `showcases` + `showcase_screenshots`, không đụng luồng `ideas`.
- Ảnh lưu `storage/app/public/showcases/` (ổ `public`), phục vụ qua `public/storage` (`storage:link`).
- Hiện ngay sau khi đăng; mod ẩn/khôi phục qua `/mod` và Filament `/admin` (ghi `moderation_logs`).
- Báo cáo dùng bảng `reports` mở rộng thêm `showcase_id` (đúng 1 đích: idea | comment | showcase).
- Không có vote/like ở bản này.

## Dữ liệu
`showcases`: id, author_id FK restrict, title varchar(100), slug varchar(120), description text, platform varchar(10) CHECK (web|mobile|khac), url varchar(500) https, state varchar(10) CHECK (published|hidden), published_at, timestamptz created_at/updated_at. Index `(state, published_at DESC, id DESC)`.
`showcase_screenshots`: id, showcase_id FK cascade, path varchar(255), sort_order smallint.
`reports`: thêm `showcase_id` FK nullable, đổi CHECK đúng 1 trong 3 đích; unique (reporter_id, showcase_id) WHERE showcase_id IS NOT NULL.

## Route
- GET `/trung-bay` — gallery, `?platform=`, cursor 12/trang.
- GET `/trung-bay/{id}-{slug}` — chi tiết.
- GET `/trung-bay/tao`, POST `/trung-bay` — đăng (auth + verified).
- GET `/trung-bay/{showcase}/sua`, PATCH `/trung-bay/{showcase}`, DELETE `/trung-bay/{showcase}` — chủ bài.
- POST `/mod/showcases/{showcase}/hide|restore` — staff.

## Validate
tiêu đề 10–100, mô tả 50–1000, platform in web|mobile|khac, url https ≤500, ảnh `image|mimes:jpg,jpeg,png,webp|max:2048` tối đa 4, tổng ảnh sau khi sửa ≤4.

## Kiểm duyệt
`moderation_logs` action `showcase.hide` / `showcase.restore`, target_type `showcase`. Báo cáo 3 lần: đưa vào hàng đợi `/mod` nhưng không tự ẩn (mod quyết định).
