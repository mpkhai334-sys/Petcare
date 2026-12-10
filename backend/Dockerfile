FROM php:8.4-cli-alpine

RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    oniguruma-dev \
    libxml2-dev \
    zip \
    unzip \
    linux-headers \
    mysql-client \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

RUN printf "upload_max_filesize=10M\npost_max_size=32M\nmemory_limit=256M\n" \
    > /usr/local/etc/php/conf.d/uploads.ini

RUN addgroup -g 1000 -S petcare \
    && adduser -u 1000 -S petcare -G petcare

WORKDIR /var/www

COPY --chown=petcare:petcare composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY --chown=petcare:petcare . .
RUN composer dump-autoload --optimize --no-interaction \
    && chown -R petcare:petcare /var/www/storage /var/www/bootstrap/cache

USER petcare

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
