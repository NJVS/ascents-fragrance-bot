#!/usr/bin/env bash
set -e

cd /var/www/html

# Configure Apache to listen on Render's assigned $PORT (defaults to 10000)
PORT="${PORT:-10000}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# If using SQLite, ensure the SQLite database file and directory exist and are writable
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    SQLITE_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$SQLITE_PATH")"
    if [ ! -f "$SQLITE_PATH" ]; then
        touch "$SQLITE_PATH"
    fi
    chown -R www-data:www-data "$(dirname "$SQLITE_PATH")"
    chmod 664 "$SQLITE_PATH"
fi

# Ensure storage and cache directories are writable
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

echo "==> Caching Laravel configuration, routes, and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Running database migrations..."
php artisan migrate --force

echo "==> Ensuring initial áscents FRAGRANCE bot settings and templates are seeded..."
php artisan db:seed --force

echo "==> Starting Apache on port ${PORT}..."
exec apache2-foreground

