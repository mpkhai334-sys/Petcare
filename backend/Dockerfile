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

RUN addgroup -g 1000 -S petcare \
    && adduser -u 1000 -S petcare -G petcare

WORKDIR /var/www

COPY --chown=petcare:petcare . .

USER petcare

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
