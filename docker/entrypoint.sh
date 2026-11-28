#!/bin/sh
set -e

echo "==> Starting LMS UKRI Container Initialization..."

# Clear stale host cache files
rm -f /var/www/html/bootstrap/cache/*.php

# Ensure storage directories exist
mkdir -p /var/www/html/storage/app/public/submissions \
         /var/www/html/storage/app/public/materials \
         /var/www/html/storage/app/public/avatars \
         /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

# Duplicate sample_tugas.pdf to materials if needed
if [ -f /var/www/html/storage/app/public/submissions/sample_tugas.pdf ] && [ ! -f /var/www/html/storage/app/public/materials/sample_tugas.pdf ]; then
    cp /var/www/html/storage/app/public/submissions/sample_tugas.pdf /var/www/html/storage/app/public/materials/sample_tugas.pdf
fi

# Wait for database if DB_HOST is set
if [ -n "$DB_HOST" ]; then
    echo "==> Waiting for database connection at $DB_HOST:${DB_PORT:-5432}..."
    until pg_isready -h "$DB_HOST" -p "${DB_PORT:-5432}" -U "${DB_USERNAME:-postgres}" > /dev/null 2>&1; do
        echo "Database is unavailable - sleeping 2 seconds..."
        sleep 2
    done
    echo "==> Database connection established!"
fi

# Ensure APP_KEY exists
if [ -z "$APP_KEY" ]; then
    echo "==> Generating Application Key..."
    php artisan key:generate --force
fi

# Run database migrations
echo "==> Running Database Migrations..."
php artisan migrate --force

# Run database seeds if requested or first run
if [ "$RUN_SEEDERS" = "true" ] || [ ! -f /var/www/html/storage/installed ]; then
    echo "==> Running Database Seeders..."
    php artisan db:seed --force || true
    touch /var/www/html/storage/installed
fi

# Link storage
echo "==> Creating storage symlink..."
rm -rf /var/www/html/public/storage 2>/dev/null || true
php artisan storage:link --force || true

# Clear any residual bootstrap cache files and discover packages
rm -f /var/www/html/bootstrap/cache/*.php
php artisan package:discover --ansi

# Fix storage permissions
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

echo "==> LMS UKRI Application is ready! Starting web server..."
exec "$@"
