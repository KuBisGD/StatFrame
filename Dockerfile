# Stage 1: builder (composer)
FROM php:8.5-fpm AS builder

# Install build deps and common extensions needed for Laravel + mongodb driver
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libssl-dev \
    libzstd-dev \
    && docker-php-ext-install intl zip bcmath \
    # && pecl install mongodb \
    && pecl install mongodb-2.3.2 \
    && docker-php-ext-enable mongodb \
    && apt-get clean && rm -rf /var/lib/apt/lists/* /tmp/*

WORKDIR /var/www

# Copy the whole app so composer scripts that call artisan can run
COPY . /var/www

# Install Composer and dependencies
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
    && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist

# Stage 2: runtime
FROM php:8.5-fpm

# Install runtime libs only
RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev \
    libzip-dev \
    && apt-get clean && rm -rf /var/lib/apt/lists/* /tmp/*

# Copy PHP extensions and conf from builder
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

# Copy entrypoint and conf.d
COPY ./docker/php-fpm/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Copy pool overrides (status ping)
COPY ./docker/common/php-fpm/conf.d/*.conf /usr/local/etc/php-fpm.d/

# Copy application code and vendor from builder
COPY --from=builder /var/www /var/www

WORKDIR /var/www

# Set permissive permissions in image (won't fail if later overridden by volumes)
RUN chown -R www-data:www-data /var/www || true \
    && chmod -R 755 /var/www || true

# NOTE: do NOT set USER here so entrypoint runs as root and can chown volumes at runtime.
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
EXPOSE 9000
CMD ["php-fpm"]