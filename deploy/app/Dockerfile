# Multi-stage: build asset (Vite) + vendor (composer) rồi gom vào image runtime php-fpm + nginx.
# Runtime: nginx 8080 -> php-fpm 127.0.0.1:9000 (xem deploy/nginx/container-web.conf).

# ---- 1. asset Vite ----
FROM node:22-alpine AS assets
WORKDIR /src
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# ---- 2. vendor composer ----
# composer:2 không có ext-intl/ext-pdo_pgsql, runtime image mới có -> bỏ qua platform req 2 ext đó.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader \
        --ignore-platform-req=ext-intl --ignore-platform-req=ext-pdo_pgsql

# ---- 3. runtime ----
FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
        nginx icu-libs libzip libpng libjpeg-turbo freetype oniguruma postgresql-libs \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS icu-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev oniguruma-dev postgresql-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl bcmath gd opcache \
    && apk del --no-network .build-deps

WORKDIR /app

COPY . .
COPY --from=vendor /app/vendor /app/vendor
COPY --from=assets /src/public/build /app/public/build

# Path config: pool riêng + nginx site riêng (bỏ www.conf mặc định để không trùng listen)
RUN rm -f /usr/local/etc/php-fpm.d/www.conf \
    && cp deploy/app/php-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-pool.conf \
    && cp deploy/nginx/container-web.conf /etc/nginx/http.d/default.conf \
    && chmod +x deploy/app/entrypoint.sh \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production
EXPOSE 8080

ENTRYPOINT ["/app/deploy/app/entrypoint.sh"]
