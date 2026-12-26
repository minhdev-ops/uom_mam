# AGENT.md — luật của dự án Ươm

## 1. Dự án là gì
Nền tảng cộng đồng: đăng ý tưởng thô → cộng đồng đánh giá (nhu cầu / khả thi / sẵn sàng trả tiền) + phản biện → Fork thành phiên bản tốt hơn → feed khám phá. SRS: `docs/srs.md`.

| Thành phần | Công nghệ | Cổng / đường dẫn |
|---|---|---|
| Web app | Laravel 12 + Blade + Livewire 4 + Tailwind | http://localhost:8000 |
| Admin | Filament v5 | http://localhost:8000/admin |
| Database | PostgreSQL 17 (Docker `uom-pg`) | 127.0.0.1:5433 / DB `uom` |
| PHP CLI | `/usr/bin/php8.4` | |
| Composer | `php8.4 ~/.local/bin/composer.phar` | |

## 2. Mười luật không thương lượng
1. Không bịa dữ liệu/chức năng; thiếu thì ghi "Chưa có dữ liệu".
2. Chưa chạy lệnh/mở trang/đọc log thì không nói "đã xong".
3. Một vòng một mục tiêu.
4. Không xoá dữ liệu, không đổi cấu hình server, không thao tác không hoàn tác được mà chưa hỏi.
5. Không sửa ứng dụng/dịch vụ ngoài dự án.
6. Không commit `.env`, khoá, mật khẩu.
7. File ≤ 500 dòng; quá thì tách module.
8. Sửa gốc, không che lỗi (`catch {}`, hạ log, `if (test)`).
9. Lỗi lặp 2 lần → dừng, đọc mã nguồn/log đầy đủ, đổi hướng.
10. Báo cáo phải có mục "chưa kiểm được".

## 3. Lệnh thường dùng
```bash
cd /home/wanmin/1.Work/03.Project/2026/uom_mam
php8.4 artisan migrate:fresh --seed          # dựng lại DB + seed
php8.4 artisan serve --host=127.0.0.1 --port=8000
php8.4 artisan test                          # chạy test
php8.4 artisan route:list
npm install && npm run build                 # khi sửa CSS/JS
```
Test dùng DB riêng `uom_test` (đặt trong phpunit.xml, không đụng DB dev).

## 4. Tài khoản mẫu (dev)
| Vai trò | Email | Mật khẩu |
|---|---|---|
| Admin | admin@uom.test | password |
| Moderator | mod@uom.test | password |
| Member | member@uom.test | password |
| Member 2 | member2@uom.test | password |

## 5. Bản đồ mã nguồn
```
app/Enums/            IdeaState, ProgressStatus, VoteCriterion, UserRole, CommentType
app/Models/           User, Idea, IdeaRevision, IdeaFork, Tag, Vote, Comment, Report, ModerationLog
app/Services/         nghiệp vụ (chống trùng, publish, fork, hot score, moderation)
app/Policies/         quyền theo vai trò + quan hệ dữ liệu
app/Livewire/         component tương tác
app/Filament/Resources admin CRUD
resources/views/      Blade (layouts/, ideas/, feed, components/)
routes/web.php        route người dùng
```
Chi tiết DB: `docs/schema.md`. Quyết định kiến trúc: `docs/adr/`.

## 6. Quy ước
| Việc | Quy ước |
|---|---|
| Ngôn ngữ giao diện | tiếng Việt, câu nói được việc phải làm |
| Ngôn ngữ mã lỗi/log/commit/tên biến | tiếng Anh |
| Phân trang feed | 20 bài/trang, cursor |
| URL chi tiết | `/i/{public_id}-{slug}` |
| Commit | `type(scope): việc đã làm` |

## 7. Định nghĩa "xong"
- [ ] Chạy được thật trên DB dev; test liên quan xanh; test cũ vẫn xanh.
- [ ] Quyền kiểm bằng Policy ở server, có test 403 cho member gọi route quản trị.
- [ ] Giao diện 390px và 1440px không tràn ngang.
- [ ] Cập nhật `docs/schema.md` / `docs/api-contract.md` khi đổi dữ liệu/hợp đồng.

## 8. Bẫy riêng của dự án
| Bẫy | Cách xử lý |
|---|---|
| PHP mặc định là 8.2 thiếu extension DB | Luôn gọi `php8.4` |
| Postgres hệ thống chiếm 5432 | DB dev dùng cổng 5433 (container `uom-pg`) |
| `skills` yêu cầu Laravel 13 | Đã chốt Laravel 12 — xem ADR 0001 |
