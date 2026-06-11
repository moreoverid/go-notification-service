FROM php:8.4-cli-alpine AS base

RUN apk add --no-cache \
        postgresql-libs \
        oniguruma \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        oniguruma-dev \
        linux-headers \
    && docker-php-ext-install \
        pdo_pgsql \
        pcntl \
        sockets \
        mbstring \
        bcmath \
    && apk del .build-deps

WORKDIR /app


FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock* ./

RUN composer install --no-interaction --prefer-dist --no-scripts

COPY . .

RUN composer dump-autoload --optimize --no-scripts \
    && php artisan package:discover --ansi


FROM php:8.4-fpm-alpine AS app

RUN apk add --no-cache \
        postgresql-libs \
        oniguruma \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        oniguruma-dev \
        linux-headers \
    && docker-php-ext-install \
        pdo_pgsql \
        pcntl \
        sockets \
        mbstring \
        bcmath \
    && apk del .build-deps

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html
RUN if [ ! -f .env ] && [ -f .env.example ]; then cp .env.example .env; fi

RUN mkdir -p \
        storage/logs \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data

CMD ["php-fpm"]
