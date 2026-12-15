#!/bin/sh
set -e

mkdir -p \
  /var/www/storage/app/private \
  /var/www/storage/app/public \
  /var/www/storage/framework/cache/data \
  /var/www/storage/framework/sessions \
  /var/www/storage/framework/views \
  /var/www/storage/logs \
  /var/www/bootstrap/cache

if [ "$(id -u)" = "0" ]; then
  chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
fi

if [ "$1" = "php-fpm" ]; then
  su-exec www-data php /var/www/artisan config:cache
  su-exec www-data php /var/www/artisan view:cache
  exec "$@"
fi

if [ "$(id -u)" = "0" ]; then
  exec su-exec www-data "$@"
fi

exec "$@"
