# syntax=docker/dockerfile:1

###############################################################################
# 1. Composer függőségek (prod) — ugyanazon a PHP-verzión, mint a runtime,
#    hogy a platform-ellenőrzés pontos legyen
###############################################################################
FROM php:8.4-cli-bookworm AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Csak a lock fájlok — réteg-cache a függőségekhez
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

# Most a teljes forrás, aztán autoloader + package discovery
COPY . .
RUN composer dump-autoload --optimize \
    && php artisan package:discover --ansi

###############################################################################
# 2. Frontend assetek (Vite + Tailwind 4)
#    A vendor kell ide, mert a Tailwind a livewire/flux blade-jeit is scanolja!
###############################################################################
FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
COPY --from=vendor /app/vendor ./vendor

RUN npm run build

###############################################################################
# 3. Runtime — Apache + PHP 8.4
###############################################################################
FROM php:8.4-apache-bookworm

RUN docker-php-ext-install pdo_mysql opcache

# Apache: DocumentRoot -> public, mod_rewrite a Laravel routinghoz
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
# A .dockerignore kizárja a storage/cache mutable tartalmát — itt tisztán újraépítjük
RUN chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p storage/app/public storage/app/private \
        storage/framework/cache/data storage/framework/sessions \
        storage/framework/testing storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache database

EXPOSE 80

ENTRYPOINT ["app-entrypoint"]
