#!/bin/bash
set -e

cd /var/www/html/backend

DB_WAIT_SECONDS="${DB_WAIT_SECONDS:-120}"
waited=0
until php artisan db:show --quiet >/dev/null 2>&1; do
    if [ "$waited" -ge "$DB_WAIT_SECONDS" ]; then
        echo "[entrypoint] database still unreachable after ${DB_WAIT_SECONDS}s, continuing so the real error surfaces"
        break
    fi
    sleep 2
    waited=$((waited + 2))
done

if [ "${RUN_BOOTSTRAP:-false}" = "true" ]; then
    php artisan migrate --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
