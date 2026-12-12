FROM dunglas/frankenphp:1.4-php8.3-alpine@sha256:60951deaba1ca48db2516e3abbe1ca6c59fd0e50f6732ef95dc2f2c9a15daf45

WORKDIR /app

# Perbarui paket keamanan Alpine, pasang ekstensi PHP (termasuk APCu), buat user non-root, dan lepas capability root
RUN apk upgrade --no-cache \
    && apk add --no-cache git unzip zip libcap \
    && install-php-extensions pdo_mysql pdo_pgsql bcmath zip opcache pcntl apcu \
    && printf "apc.enabled=1\napc.shm_size=32M\napc.enable_cli=1\n" > /usr/local/etc/php/conf.d/99-apcu.ini \
    && setcap -r /usr/local/bin/frankenphp \
    && apk del --no-cache libcap \
    && addgroup -S -g 1000 appgroup \
    && adduser -S -u 1000 -G appgroup appuser \
    && mkdir -p /tmp/caddy-config /tmp/caddy-data /data/caddy /config/caddy \
    && chown -R appuser:appgroup /app /tmp/caddy-config /tmp/caddy-data /data/caddy /config/caddy

# Direktori XDG writable untuk Caddy/FrankenPHP saat berjalan sebagai non-root
ENV XDG_CONFIG_HOME=/tmp/caddy-config \
    XDG_DATA_HOME=/tmp/caddy-data \
    CADDY_ADMIN=off

# Ambil binary Composer versi spesifik dengan digest SHA256
COPY --from=composer:2.8@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c /usr/bin/composer /usr/bin/composer

# 1. Salin composer.json & composer.lock terlebih dahulu untuk Docker layer caching
COPY --chown=appuser:appgroup composer.json composer.lock ./

# 2. Install dependensi PHP produksi
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# 3. Salin kode aplikasi dengan kepemilikan non-root
COPY --chown=appuser:appgroup . .

# 4. Optimasi autoloader dan pastikan izin direktori runtime Laravel dimiliki appuser
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R appuser:appgroup /app/storage /app/bootstrap/cache /app/vendor \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8000

HEALTHCHECK --interval=10s --timeout=5s --retries=3 --start-period=20s \
    CMD curl -fsS http://localhost:8000/health || exit 1

USER appuser

CMD ["frankenphp", "php-server", "--listen", ":8000", "--root", "/app/public", "--access-log"]
