#!/usr/bin/env sh
set -eu

if [ -f /var/www/.env ]; then
  sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' /var/www/.env
  sed -i 's/^DB_HOST=.*/DB_HOST=mysql/' /var/www/.env
  sed -i 's/^DB_PORT=.*/DB_PORT=3306/' /var/www/.env
  sed -i 's/^DB_DATABASE=.*/DB_DATABASE=kantin/' /var/www/.env
  sed -i 's/^DB_USERNAME=.*/DB_USERNAME=kantin/' /var/www/.env
  sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD=kantin_password/' /var/www/.env
elif [ -f /var/www/.env.example ]; then
  cp /var/www/.env.example /var/www/.env
  sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' /var/www/.env
  sed -i 's/^DB_HOST=.*/DB_HOST=mysql/' /var/www/.env
  sed -i 's/^DB_PORT=.*/DB_PORT=3306/' /var/www/.env
  sed -i 's/^DB_DATABASE=.*/DB_DATABASE=kantin/' /var/www/.env
  sed -i 's/^DB_USERNAME=.*/DB_USERNAME=kantin/' /var/www/.env
  sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD=kantin_password/' /var/www/.env
fi

if [ -f /var/www/artisan ]; then
  php /var/www/artisan key:generate --force || true
fi

exec "$@"
