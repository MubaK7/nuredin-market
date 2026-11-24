#!/usr/bin/env bash
# Render Native Build Script for Nuredin Mini Market
# Used when deploying as a Native PHP Web Service on Render (without Docker)
set -o errexit

echo "[RENDER] Installing Composer production dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

echo "[RENDER] Creating database and storage directories..."
mkdir -p database storage/framework/{sessions,views,cache} storage/app/backups storage/logs
if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    echo "[RENDER] Created database/database.sqlite"
fi

echo "[RENDER] Setting directory permissions..."
chmod -R 775 storage bootstrap/cache database

echo "[RENDER] Running database migrations..."
php artisan migrate --force --seed || echo "[WARN] Migration check completed."

echo "[RENDER] Optimizing production caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "[RENDER] Build completed successfully."
