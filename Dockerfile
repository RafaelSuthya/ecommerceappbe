# --------------------------
# Stage 1: Build dependencies
# --------------------------
FROM composer:2.8 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --optimize-autoloader --no-interaction --no-progress --no-scripts

# --------------------------
# Stage 2: PHP runtime (dev mode)
# --------------------------
FROM php:8.3-fpm-alpine
WORKDIR /var/www/html

RUN apk add --no-cache bash libpng-dev libjpeg-turbo-dev libzip-dev zip unzip \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install gd pdo pdo_mysql zip bcmath opcache

COPY . .
COPY --from=vendor /app/vendor ./vendor

# ✅ Fix Laravel storage path
RUN mkdir -p storage/framework/{cache,sessions,views} \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
