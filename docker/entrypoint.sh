#!/bin/sh
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY belum diisi. Generate dengan: php artisan key:generate --show" >&2
    exit 1
fi

# Render (and some other PaaS) inject PORT and expect the process to bind to it.
PORT="${PORT:-80}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Optional SQLite fallback (single-server deployments with a persistent volume).
if [ "${DB_CONNECTION:-}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    case "$DB_FILE" in
        /*) ;;
        *) DB_FILE="/var/www/html/$DB_FILE" ;;
    esac
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
    chown www-data:www-data "$DB_FILE"
fi

php artisan package:discover --ansi
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    # External databases (Neon) can take a few seconds to accept connections
    # during a cold start, so retry before giving up on the deploy.
    attempt=1
    while ! php artisan migrate --force; do
        if [ "$attempt" -ge 12 ]; then
            echo "Migrasi gagal setelah 12 percobaan." >&2
            exit 1
        fi
        attempt=$((attempt + 1))
        echo "Migrasi gagal, mencoba lagi (${attempt}/12)..." >&2
        sleep 5
    done
fi

# Optional first-boot admin. The --if-empty flag makes this a no-op once the
# database already has users, so the environment variables can stay in place.
if [ -n "${INITIAL_ADMIN_EMAIL:-}" ] && [ -n "${INITIAL_ADMIN_PASSWORD:-}" ]; then
    php artisan gercep:create-director \
        --if-empty \
        --code="${INITIAL_ADMIN_CODE:-DIR-001}" \
        --name="${INITIAL_ADMIN_NAME:-Direktur}" \
        --email="${INITIAL_ADMIN_EMAIL}" \
        --password="${INITIAL_ADMIN_PASSWORD}" || true
fi

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
