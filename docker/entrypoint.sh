#!/bin/sh
set -e

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

mkdir -p database storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
fi

chmod -R 777 database storage bootstrap/cache

if [ -z "$APP_KEY" ]; then
    php artisan key:generate --force
fi

php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

PORT="${PORT:-8080}"
exec php artisan serve --host=0.0.0.0 --port="$PORT" --no-reload
