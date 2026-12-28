#!/bin/sh
set -e

cd /app

# APP_KEY phải có trước khi cache config; thiếu thì dừng hẳn để Coolify báo lỗi rõ.
if [ -z "$APP_KEY" ]; then
    echo "APP_KEY chua duoc set — them vao env Coolify" >&2
    exit 1
fi

# Volume bind mount ./app/storage ghi đè quyền trong image -> chown lại mỗi lần start.
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Build-time image không có DB: chạy migrate ở đây, lúc db đã healthy.
php artisan config:clear
php artisan migrate --force
php artisan storage:link || true
php artisan filament:assets || true

# optimize = config+route+view cache; nếu route closure không cache được thì cache từng phần.
# ponytail: fallback 3 lệnh riêng thay vì optimize — bỏ khi route đã closure-free.
php artisan optimize || {
    php artisan config:cache
    php artisan route:cache || true
    php artisan view:cache
}

php-fpm -D
exec nginx -g 'daemon off;'
