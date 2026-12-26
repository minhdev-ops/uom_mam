# ADR 0001 — Kiến trúc Ươm (Laravel 12 monolith + Filament)

- Ngày: 26/12/2026 · Trạng thái: chấp nhận

## Bối cảnh
SRS gốc ghi Laravel 13 + PHP 8.3+, Blade + Livewire + PostgreSQL, một monolith. Máy dev có PHP 8.4.26 nhưng thiếu extension Postgres gốc; Postgres hệ thống không có thông tin đăng nhập. Người dùng chốt dùng Laravel 12 thay cho 13 (ổn định hơn, các package hệ sinh thái tương thích đầy đủ) và muốn có trang quản trị nhanh bằng admin của hệ sinh thái Laravel (Filament).

## Lựa chọn
- **Laravel 12** (12.78.0), PHP 8.4.
- **Filament v5** cho trang quản trị tại `/admin` (Full CRUD cho toàn bộ bảng, dùng chung model/Policy với web app).
- **Livewire 4** cho các form tương tác (đăng/sửa ý tưởng, vote, bình luận, Fork).
- **Postgres 17** chạy trong Docker (`uom-pg`, cổng 5433, DB `uom`, user `uom`) — không đụng Postgres hệ thống 5432. Extension `pg_trgm` bật sẵn.
- Hàng đợi/cache/session dùng driver `database` (đúng SRS, không cần Redis).
- Giao diện người dùng: Blade + Tailwind, mobile-first, tiếng Việt, phong cách "xinh/cute, dễ học".

## Hệ quả
- Lệch SRS một major version (13 → 12): chấp nhận, tính năng dùng không nằm ở chỗ khác biệt 12 vs 13.
- Filament v5 yêu cầu Livewire 4: cả web app dùng chung Livewire 4.
- Dev chạy trực tiếp trên máy (`php8.4 artisan serve --port=8000`), DB qua Docker cổng 5433; `deploy/docker-compose.yml` dùng cho production sau này.

## Đã cân nhắc
- Laravel 13: nhánh 13.x có nhưng người dùng chốt 12 để ổn định.
- Filament v4 + Livewire 3: ổn định hơn nhưng người dùng chọn v5 + Livewire 4 (mới nhất).
- Nova: bản trả phí, không dùng.
- Dùng Postgres hệ thống 5432: không có mật khẩu, nên tách container riêng.

## Phân tầng (theo ai-playbook 02-ARCHITECTURE)
```
routes/web.php → Controller (mỏng) → Service (nghiệp vụ, transaction) → Model/Repository (truy vấn)
app/
  Actions/           ← nghiệp vụ đơn lẻ (PublishIdea, CastVote, CreateFork, ...)
  Services/          ← phối hợp nhiều action, chống trùng, tính hot_score
  Policies/          ← quyền: IdeaPolicy, CommentPolicy, UserPolicy, ReportPolicy
  Enums/             ← IdeaState, ProgressStatus, VoteCriterion, UserRole, CommentType
  Livewire/          ← component tương tác
  Filament/Resources ← admin CRUD
```
Quy tắc: Controller không chứa SQL; Policy quyết định quyền ở server; mọi thao tác ghi kiểm tra quyền + ghi vết khi là quản trị.
