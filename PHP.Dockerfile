FROM php:8.3-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev \
    && docker-php-ext-install pdo pdo_mysql \
    && curl -sS https://getcomposer.org/installer -o composer-setup.php \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && rm composer-setup.php \
    && rm -rf /var/lib/apt/lists/*

RUN echo "upload_max_filesize = 10M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 10M" >> /usr/local/etc/php/conf.d/uploads.ini

# Do not print notices/warnings/deprecations into the HTTP body — it breaks JSON APIs
# (e.g. PHP 8.5 + stripe-php may emit curl_close() deprecation before JSON).
RUN printf '%s\n' 'display_errors = Off' 'log_errors = On' \
    >> /usr/local/etc/php/conf.d/zz-api-json.ini

WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1
CMD ["sh", "-lc", "[ -f vendor/autoload.php ] || composer install --no-interaction --no-progress; exec php-fpm"]