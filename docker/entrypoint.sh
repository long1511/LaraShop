#!/bin/sh
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
  echo "APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
  exit 1
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
  touch database/database.sqlite
  chown www-data:www-data database/database.sqlite
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

# Seed demo data once (accounts, products, orders)
if [ "$SEED_DEMO" = "true" ] && [ ! -f storage/app/.seeded ]; then
  php artisan db:seed --force
  touch storage/app/.seeded
fi

chown -R www-data:www-data storage bootstrap/cache
exec "$@"
