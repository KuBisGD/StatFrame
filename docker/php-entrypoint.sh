#!/bin/sh
set -e

# Create required runtime directories
mkdir -p /var/www/storage/framework/views /var/www/storage/framework/cache /var/www/storage/logs /var/www/bootstrap/cache

# Try to set ownership; if chown fails (e.g., Windows bind mount), fallback to permissive chmod
if chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache 2>/dev/null; then
  echo "Ownership set to www-data"
else
  echo "chown failed; applying chmod fallback"
  find /var/www/storage -type d -exec chmod 0775 {} + || true
  find /var/www/storage -type f -exec chmod 0664 {} + || true
  chmod -R 775 /var/www/bootstrap/cache || true
fi

# Optionally clear Laravel caches in dev (controlled by env)
if [ "${CLEAR_LARAVEL_CACHE:-0}" = "1" ]; then
  php artisan config:clear || true
  php artisan cache:clear || true
  php artisan view:clear || true
fi

# Execute the container command (php-fpm)
exec "$@"