FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    bash \
    curl \
    git \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    unzip \
    zip

RUN docker-php-ext-install intl pdo pdo_mysql zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /opt/laravel-seed
RUN composer create-project laravel/laravel . "11.*" --prefer-dist --no-interaction

COPY docker/entrypoint.sh /usr/local/bin/init-laravel
RUN chmod +x /usr/local/bin/init-laravel

WORKDIR /var/www
ENTRYPOINT ["init-laravel"]
CMD ["php-fpm"]
