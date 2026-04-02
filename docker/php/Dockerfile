# ============================================================
# PHP-FPM 8.3 — Laravel 11 專用映像 (PostgreSQL 版)
# ============================================================
FROM php:8.3-fpm-alpine

# ── 時區設定 ──────────────────────────────────────────────
ENV TZ=Asia/Taipei
RUN apk add --no-cache tzdata && \
    cp /usr/share/zoneinfo/$TZ /etc/localtime && \
    echo $TZ > /etc/timezone

# ── 系統依賴（含 PostgreSQL 標頭）────────────────────────
RUN apk add --no-cache \
    bash \
    git \
    curl \
    zip \
    unzip \
    rsync \
    nodejs \
    npm \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    oniguruma-dev \
    icu-dev \
    linux-headers \
    postgresql-dev \
    postgresql-client

# ── PHP 擴充套件 ──────────────────────────────────────────
RUN docker-php-ext-configure gd --with-freetype --with-jpeg && \
    docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache

# ── Redis 擴充（PECL）────────────────────────────────────
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS && \
    pecl install redis && \
    docker-php-ext-enable redis && \
    apk del .build-deps

# ── Composer ──────────────────────────────────────────────
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# ── 工作目錄 ──────────────────────────────────────────────
WORKDIR /var/www/html

# ── 建立應用使用者（與 Nginx 共用 uid/gid）──────────────
RUN addgroup -g 1000 appgroup && \
    adduser -D -u 1000 -G appgroup appuser && \
    chown -R appuser:appgroup /var/www/html

USER appuser

EXPOSE 9000
CMD ["php-fpm"]
