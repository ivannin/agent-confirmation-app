FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    $PHPIZE_DEPS \
    sqlite-dev \
    linux-headers \
    && docker-php-ext-install pdo_sqlite \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

RUN addgroup -g 1000 app && adduser -G app -u 1000 -D app \
    && chown -R app:app /var/www/html

USER app
