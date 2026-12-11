# ---- 1. Install PHP dependencies ------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-req=ext-*
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# ---- 2. Runtime: FrankenPHP (PHP 8.2 + built-in web server) ---------------
FROM dunglas/frankenphp:1-php8.2-alpine

RUN install-php-extensions pdo_mysql opcache intl zip pcntl bcmath

ENV SERVER_NAME=:80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

WORKDIR /app
COPY --from=vendor /app /app
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

RUN php artisan package:discover --ansi \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
# The base image's CMD (frankenphp run) serves /app/public on $SERVER_NAME.
