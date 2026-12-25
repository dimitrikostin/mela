# Лёгкий образ PHP-FPM на Alpine: pgsql, redis, gd (jpeg/webp), exif, opcache
FROM php:8.3-fpm-alpine

RUN apk add --no-cache icu-libs libzip libpng libjpeg-turbo libwebp freetype libpq \
 && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev libpng-dev \
        libjpeg-turbo-dev libwebp-dev freetype-dev postgresql-dev linux-headers \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql gd exif intl zip opcache pcntl bcmath \
 && pecl install redis && docker-php-ext-enable redis \
 && apk del .build-deps && rm -rf /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html
