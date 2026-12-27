# Ươm — vườn ý tưởng cộng đồng

Nền tảng cộng đồng: đăng ý tưởng thô → cộng đồng đánh giá (nhu cầu / khả thi / sẵn sàng trả tiền) → phản biện → Fork thành phiên bản tốt hơn → trưng bày sản phẩm.

## Stack

- Laravel 12 + Blade + Tailwind v4 (Vite)
- Filament v5 admin tại `/admin`
- PostgreSQL 17 (extension `pg_trgm`), PHP 8.4
- Mail SMTP (dev dùng Mailpit), Google OAuth (tuỳ chọn), OTP điện thoại sau cờ `REQUIRE_PHONE_OTP`

## Chạy dev

```bash
cp .env.example .env
php artisan key:generate
# cấu hình DB_* trỏ tới Postgres local
php artisan migrate --seed
npm install && npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Tài khoản mẫu (chỉ seed ở local/testing): `admin@uom.test`, `mod@uom.test`, `member@uom.test`, `member2@uom.test` — mật khẩu `password`.

## Kiểm thử

```bash
php artisan test        # dùng DB uom_test trong phpunit.xml
```

## Đưa lên production

Xem `docs/RUNBOOK.md` (biến môi trường, migrate, queue, scheduler, backup) và `.github/workflows/deploy.yml`, `deploy/nginx-site.conf`, `deploy/docker-compose.yml`.

## Tài liệu

- `AGENT.md` — luật dự án, lệnh thường dùng
- `docs/srs.md` — yêu cầu
- `docs/schema.md` — lược đồ dữ liệu
- `docs/adr/` — quyết định kiến trúc
- `docs/RUNBOOK.md` — vận hành production
