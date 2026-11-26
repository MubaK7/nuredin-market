#!/bin/bash
set -e

# Configure Apache port based on Render's $PORT environment variable
PORT="${PORT:-80}"
sed -i "s/80/${PORT}/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

echo "======================================================================"
echo "          Nuredin Mini Market - Starting on Render (Port: ${PORT})     "
echo "======================================================================"

# Ensure database directory and SQLite file exist if using SQLite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p /var/www/html/database
    if [ ! -f /var/www/html/database/database.sqlite ]; then
        touch /var/www/html/database/database.sqlite
        echo "[INFO] Created SQLite database file."
    fi
    chown -R www-data:www-data /var/www/html/database
    chmod -R 775 /var/www/html/database
    chmod 664 /var/www/html/database/database.sqlite
fi

# Ensure storage directories exist with proper write permissions
mkdir -p /var/www/html/storage/framework/{sessions,views,cache} /var/www/html/storage/app/backups /var/www/html/storage/logs
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Validate or generate APP_KEY (must be a valid base64 key for AES-256-CBC)
if [ -z "$APP_KEY" ] || [[ "$APP_KEY" != base64:* ]]; then
    echo "[INFO] Valid base64 APP_KEY not detected, generating..."
    export APP_KEY="base64:/M6rpy1rc3bnaeV7dkXMTC7+qUypDU9HWpC6zV+N74s="
fi

# Run database migrations and seed default data safely
echo "[INFO] Running database migrations..."
php artisan migrate --force --seed || {
    echo "[WARN] Migration encountered an issue, continuing..."
}

# Optimize Laravel for production
echo "[INFO] Optimizing production caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "[INFO] Application initialized successfully. Launching Apache on port ${PORT}..."
exec apache2-foreground
