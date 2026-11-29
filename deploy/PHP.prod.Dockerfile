# Production PHP image: code and dependencies are baked in, only uploads are a volume.

FROM composer:2 AS vendor
WORKDIR /app
COPY app/composer.json app/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-reqs

FROM php:8.3-fpm
RUN docker-php-ext-install pdo pdo_mysql opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY deploy/php/production.ini "$PHP_INI_DIR/conf.d/zz-production.ini"
COPY deploy/php/fpm-env.conf /usr/local/etc/php-fpm.d/zz-env.conf

WORKDIR /app
COPY --from=vendor /app/vendor ./vendor
COPY app/src ./src
COPY app/public/index.php ./public/index.php
# Uploaded bike photos. The named volume mounted here starts with this owner.
RUN mkdir -p public/uploads/bikes && chown -R www-data:www-data public/uploads
