# Imagen única de Tarevo: nginx + PHP-FPM en el mismo contenedor.
# Dokploy la construye desde el repositorio al pulsar "Deploy".
FROM php:8.5.12-fpm-trixie@sha256:f665ad19c093eee54db3a03c89102d6828b1bbf4f327689e5947a8686c6585a1

WORKDIR /var/www/html

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    APP_ENV=production \
    SESSION_SECURE_COOKIE=true \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

# Paquetes del sistema y extensiones de PHP que usa la app (PostgreSQL).
RUN set -eu; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        gosu \
        libicu-dev \
        libpq-dev \
        libzip-dev \
        nginx \
        unzip; \
    docker-php-ext-install -j"$(nproc)" intl pdo_pgsql zip; \
    apt-get clean; \
    rm -rf /var/lib/apt/lists/*; \
    # Logs de nginx a la salida del contenedor (visibles en Dokploy).
    ln -sf /dev/stdout /var/log/nginx/access.log; \
    ln -sf /dev/stderr /var/log/nginx/error.log; \
    rm -f /etc/nginx/sites-enabled/default

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY docker/php/fpm.conf /usr/local/etc/php-fpm.d/zz-tarevo.conf
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

# Dependencias primero, para reutilizar esta capa si composer.lock no cambia.
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --no-autoloader \
    --prefer-dist

COPY . .

RUN set -eu; \
    chmod +x /usr/local/bin/entrypoint; \
    composer dump-autoload --no-dev --optimize --no-scripts; \
    rm -f bootstrap/cache/*.php; \
    php artisan package:discover --ansi; \
    mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs; \
    chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/up") === false ? 1 : 0);'

ENTRYPOINT ["entrypoint"]
