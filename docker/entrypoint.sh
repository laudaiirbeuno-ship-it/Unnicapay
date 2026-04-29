#!/usr/bin/env sh
set -e
cd /var/www/html

if [ "${APP_ENV:-local}" = "production" ]; then
    php artisan config:cache
    php artisan view:cache
fi

if [ "${RUN_MIGRATIONS_ON_BOOT:-false}" = "true" ] || [ "${RUN_MIGRATIONS_ON_BOOT:-false}" = "1" ]; then
    php artisan migrate --force --no-interaction
fi

exec "$@"
