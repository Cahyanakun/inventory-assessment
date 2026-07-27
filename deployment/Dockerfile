# Stage 1: Composer dependencies
FROM composer:2 AS composer-deps
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Stage 2: Node build (compile assets)
FROM node:20-alpine AS node-build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources/ resources/
COPY vite.config.js ./
RUN npm run build

# Stage 3: Production PHP-FPM image
FROM php:8.4-fpm AS production
RUN apt-get update && apt-get install -y \
    libicu-dev libzip-dev libpng-dev \
    && docker-php-ext-configure intl \
    && docker-php-ext-install pdo_mysql intl zip gd opcache

# Copy app code
WORKDIR /var/www
COPY . .
COPY --from=composer-deps /app/vendor ./vendor
COPY --from=node-build /app/public/build ./public/build

# Copy composer binary to run dump-autoload
COPY --from=composer-deps /usr/bin/composer /usr/bin/composer

# Finish composer autoloader now that full app code is present
RUN composer dump-autoload --optimize --no-dev

# Clean up composer binary from production image
RUN rm /usr/bin/composer

# Production PHP settings (opcache enabled, no xdebug)
COPY deployment/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini

RUN chown -R www-data:www-data /var/www \
    && chmod -R 775 storage bootstrap/cache

USER www-data
EXPOSE 9000
CMD ["php-fpm"]
