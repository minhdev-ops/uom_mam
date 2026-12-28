# RUNBOOK — Ươm

- Cập nhật lần cuối: 28/12/2026

## 1. Hệ thống ở đâu

| Thành phần | Giá trị |
|---|---|
| Stack | Laravel 12 + Blade + Tailwind (Vite) + Filament v5 (admin) |
| PHP | 8.4 (extensions: pdo_pgsql, pgsql, mbstring, intl, gd, fileinfo, bcmath) |
| Database | PostgreSQL 17 + extension `pg_trgm` |
| Mail | SMTP thật ở production (Mailpit chỉ dùng dev) |
| Thư mục deploy | `/opt/uom` (mặc định của workflow) |
| Web server | nginx → PHP-FPM (`deploy/nginx-site.conf`) |
| Queue | `QUEUE_CONNECTION=database` (`php artisan queue:work`) |
| Scheduler | cron chạy `php artisan schedule:run` mỗi phút |
| Health check | `GET /health` (JSON) và `/up` |
| Admin | đường dẫn riêng theo `ADMIN_PATH` (mặc định `admin`) |

Mật khẩu, khoá: để trong secret manager / `.env` trên server (không commit, không ghi vào đây).

## 2. Lệnh thường dùng

```bash
cd /opt/uom

# xem log
tail -f storage/logs/laravel.log

# migrate + seed KHÔNG chạy seed ở production (seeder tự bỏ qua tài khoản mẫu ngoài local/testing)
php artisan migrate --force

# cache cho production
php artisan optimize            # config + route + view cache
php artisan optimize:clear      # xoá cache khi cần

# queue + scheduler
php artisan queue:work --tries=3 --sleep=3
crontab -e   # * * * * * cd /opt/uom && php artisan schedule:run >> /dev/null 2>&1

# sao lưu DB
pg_dump -Fc -h 127.0.0.1 -p 5433 -U uom uom > /opt/backups/uom-$(date +%F-%H%M).dump

# kiểm tra sức khoẻ
curl -s -o /dev/null -w "%{http_code}\n" https://<ten-mien>/health   # 200
```

## 3. Biến môi trường production bắt buộc

```
ADMIN_PATH=quan-tri-uom-<chuoi-rieng>   # đường dẫn admin riêng, chỉ a-z/0-9/gạch ngang
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<ten-mien>
APP_KEY=...                     # php artisan key:generate --show
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=uom
DB_USERNAME=uom
DB_PASSWORD=...
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@<ten-mien>
REQUIRE_PHONE_OTP=false         # bật khi đã có SMS gateway thật
PHONE_OTP_LOG_CODE=false        # không bao giờ bật ở production
GOOGLE_CLIENT_ID=...            # để trống nếu tắt đăng nhập Google
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://<ten-mien>/auth/google/callback
```

Tạo tài khoản admin đầu tiên: điền `ADMIN_EMAIL` + `ADMIN_PASSWORD` (>= 12 ký tự, có hoa/thường/số) vào `.env` rồi chạy

```bash
php artisan uom:ensure-admin     # chỉ tạo khi email chưa tồn tại
```

Sau lần deploy đầu, xoá `ADMIN_PASSWORD` khỏi `.env`. Đổi mật khẩu về sau bằng `php artisan uom:set-staff-password <email>` hoặc trang `/mod/mat-khau`.

## 4. Deploy và rollback

Workflow `.github/workflows/deploy.yml`: test (Postgres service) → build Vite → rsync code + `public/build` → `composer install --no-dev` → `migrate --force` → cache → kiểm tra `/health`. Secrets: `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_PATH`, `SITE_URL`.

Rollback tay:

```bash
cd /opt/uom
ls -1 backups/                                    # chọn bản trước sự cố
tar -xzf backups/app.<moc>.tar.gz -C /opt/uom
php artisan migrate:rollback --force              # nếu bản lỗi có migration mới
php artisan optimize:clear && php artisan optimize
```

## 5. Sự cố thường gặp

| Hiện tượng | Bước đầu tiên |
|---|---|
| 502 / trang trắng | `systemctl status php8.4-fpm` → `tail storage/logs/laravel.log` → `nginx -t` |
| 419 khi submit form | `APP_URL`/HTTPS, `SESSION_SECURE_COOKIE=true`, thời hạn session |
| Ảnh trưng bày 404 | `php artisan storage:link`, quyền ghi `storage/app/public` |
| Migration lỗi | `php artisan migrate:status`, kiểm tra `DB_*`, đọc log |
| Mail không gửi | kiểm tra `MAIL_*`, log Laravel, thư mục spam |
| Lệch số phiếu/bình luận | `php artisan uom:recount-votes`, `php artisan uom:recompute-hot` |

## 6. Việc định kỳ

| Việc | Nhịp | Ai |
|---|---|---|
| Kiểm tra file sao lưu mới | hằng ngày | cron + cảnh báo |
| Kiểm ổ đĩa, dung lượng log | hằng tuần | người trực |
| Thử khôi phục từ backup | hằng tháng | người trực |
| `composer audit` + `npm audit` | hằng quý | người phát triển |
| Xem lại ADR | hằng quý | người phát triển |
