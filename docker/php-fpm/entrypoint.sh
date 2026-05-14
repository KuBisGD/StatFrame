#!/bin/sh
set -e

try_chown() {
  target="$1"
  if [ -e "$target" ]; then
    if chown -R www-data:www-data "$target" 2>/dev/null; then
      echo "chown succeeded: $target"
    else
      echo "WARNING: chown failed for $target (likely host bind mount). Using chmod fallback."
      find "$target" -type d -exec chmod 0775 {} + 2>/dev/null || true
      find "$target" -type f -exec chmod 0664 {} + 2>/dev/null || true
    fi
  else
    echo "Creating missing path: $target"
    mkdir -p "$target"
    if chown -R www-data:www-data "$target" 2>/dev/null; then
      echo "chown succeeded: $target"
    else
      echo "chown failed after create; applying chmod fallback for $target"
      find "$target" -type d -exec chmod 0775 {} + 2>/dev/null || true
      find "$target" -type f -exec chmod 0664 {} + 2>/dev/null || true
    fi
  fi
}

# If storage-init exists and storage is missing, populate it
if [ -d /var/www/storage-init ] && [ ! -d /var/www/storage ]; then
  mkdir -p /var/www/storage
  cp -a /var/www/storage-init/. /var/www/storage || true
fi

# Ensure all required runtime directories exist
mkdir -p /var/www/storage \
         /var/www/storage/framework \
         /var/www/storage/framework/views \
         /var/www/storage/framework/cache \
         /var/www/storage/framework/sessions \
         /var/www/storage/logs \
         /var/www/bootstrap/cache

# Ensure .gitkeep or placeholder files exist so empty dirs are visible in some setups
touch /var/www/storage/framework/views/.gitkeep || true
touch /var/www/storage/framework/cache/.gitkeep || true
touch /var/www/storage/framework/sessions/.gitkeep || true
touch /var/www/storage/logs/.gitkeep || true
touch /var/www/bootstrap/cache/.gitkeep || true

# Try to set ownership (works for Docker volumes); fallback for bind mounts
try_chown /var/www/storage
try_chown /var/www/bootstrap/cache

# If APP_KEY missing warn (useful in production)
if [ -z "$APP_KEY" ]; then
  echo "WARNING: APP_KEY is not set. Set APP_KEY in your environment (.env) before running in production."
fi

# Optional: clear Laravel caches in dev if CLEAR_LARAVEL_CACHE=1
if [ "${CLEAR_LARAVEL_CACHE:-0}" = "1" ]; then
  echo "CLEAR_LARAVEL_CACHE=1: clearing Laravel caches (config, route, view, cache)"
  php artisan config:clear || true
  php artisan route:clear || true
  php artisan view:clear || true
  php artisan cache:clear || true
fi

# Ensure session path is set to storage/framework/sessions when using file sessions
# (This is a no-op if your app uses a different session driver)
if [ "${SESSION_DRIVER:-file}" = "file" ]; then
  # ensure PHP session.save_path exists and is writable
  SESSION_PATH="/var/www/storage/framework/sessions"
  mkdir -p "$SESSION_PATH"
  try_chown "$SESSION_PATH"
  # set permissive perms if chown failed
  chmod 0775 "$SESSION_PATH" 2>/dev/null || true
fi

# Execute the container command (php-fpm)
exec "$@"