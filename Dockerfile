# syntax=docker/dockerfile:1.7

# ============================================
# Stage 1: PHP Composer dependencies
# ============================================
FROM php:8.4-cli-alpine AS vendor

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions gd zip pdo_mysql pdo_sqlite intl bcmath exif pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-scripts \
    --optimize-autoloader

# ============================================
# Stage 2: Frontend assets (Vite 7 + Vue 3)
# ============================================
FROM node:22-alpine AS frontend

ARG VITE_BASE_URL=""
ARG VITE_APP_NAME="KlinikYayasan"
ENV VITE_BASE_URL=${VITE_BASE_URL}
ENV VITE_APP_NAME=${VITE_APP_NAME}

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
# Required by resources/js/app.js: import { ZiggyVue } from '../../vendor/tightenco/ziggy';
COPY --from=vendor /app/vendor/tightenco/ziggy ./vendor/tightenco/ziggy

RUN npm run build

# ============================================
# Stage 3: Production runtime (PHP-FPM + Nginx)
# ============================================
FROM php:8.4-fpm-alpine AS runtime

RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    tzdata

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions \
    pdo_mysql \
    pdo_sqlite \
    gd \
    zip \
    intl \
    bcmath \
    exif \
    pcntl \
    opcache

WORKDIR /var/www/html

# Copy application source
COPY . .

# Copy compiled vendor & frontend build artifacts
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

# Container configs
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-klinik.ini
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /run/nginx \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && php artisan package:discover --ansi

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=25s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
