# syntax=docker/dockerfile:1
FROM php:8.5-fpm AS base

# Install system deps and PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    ca-certificates \
    && docker-php-ext-install pdo pdo_mysql intl zip opcache \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working dir
WORKDIR /var/www

# Copy application files (use .dockerignore to exclude vendor if you want composer in build)
COPY . /var/www

# Install PHP dependencies (production friendly)
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist || true

# Ensure runtime directories exist and set baseline permissions
RUN mkdir -p /var/www/storage/framework/views /var/www/storage/framework/cache /var/www/storage/logs /var/www/bootstrap/cache \
    && chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# Copy entrypoint (added below) and make executable
COPY docker/php-entrypoint.sh /usr/local/bin/php-entrypoint.sh
RUN chmod +x /usr/local/bin/php-entrypoint.sh

# Expose FPM port and set entrypoint
EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/php-entrypoint.sh"]
CMD ["php-fpm"]