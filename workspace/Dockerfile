# Multi-stage build: Node stage untuk build assets
FROM node:20 AS node-builder

ARG APP_BUILD_ID
ARG RENDER_GIT_COMMIT

WORKDIR /app
COPY ematerai-internal/package*.json ./
RUN npm ci --legacy-peer-deps --no-audit --no-fund
RUN npm install @rollup/rollup-linux-x64-gnu --save-optional --legacy-peer-deps || true
COPY ematerai-internal/. .
RUN BUILD_ID="${APP_BUILD_ID:-${RENDER_GIT_COMMIT:-$(date -u +%Y%m%d%H%M%S)}}" \
    && printf '%s\n' "$BUILD_ID" > /tmp/build-id \
    && export APP_BUILD_ID="$BUILD_ID" \
    && rm -rf node_modules/.vite \
    && rm -rf public/build \
    && npm run build

# PHP stage untuk aplikasi utama
FROM php:8.5.13-fpm

ARG APP_BUILD_ID
ARG RENDER_GIT_COMMIT

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git unzip curl libpq-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql zip gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Configure PHP upload settings
RUN echo "upload_max_filesize = 12M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 12M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit = 1024M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/internal

# Install Composer
# RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Atau cara 2: copy dari image resmi
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Copy application files (exclude .env for security)
COPY ematerai-internal/. .

# Pastikan public/build hanya berisi output Vite dari node-builder stage.
RUN rm -rf public/build

# Copy built assets from node-builder stage after application files so stale
# source build artifacts can never overwrite the fresh generated build.
COPY --from=node-builder /app/public/build ./public/build
COPY --from=node-builder /app/public/assets ./public/assets

COPY --from=node-builder /tmp/build-id /tmp/build-id

# Generate build version for Laravel and Nginx-served public metadata.
RUN BUILD_ID="$(cat /tmp/build-id)" \
    && printf '%s\n' "$BUILD_ID" > bootstrap/build-id \
    && printf '%s\n' "$BUILD_ID" > public/build-version.txt \
    && echo "APP_BUILD_ID=$BUILD_ID"

# Copy shared library untuk path repository
COPY legospay/ematerai-shared ./ematerai-shared

# Update composer.json repository path untuk Docker environment
RUN sed -i 's|"url": "\.\./legospay/ematerai-shared"|"url": "ematerai-shared"|g' composer.json && \
    cat composer.json | grep -A 5 repositories

# Hapus composer.lock agar composer install generate ulang dengan path yang benar
RUN rm -f composer.lock

# Install PHP dependencies (production only)
RUN composer install --optimize-autoloader --no-scripts

# Copy startup script
COPY ematerai-internal/entrypoint.sh /entrypoint.sh

# Set proper permissions
RUN mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views \
    && chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chmod +x /entrypoint.sh

# Run as non-root user for security, di server production dilarang menggunakan user root
USER www-data

# Expose PHP-FPM port (for Nginx reverse proxy)
# EXPOSE 9000

ENTRYPOINT ["/entrypoint.sh"]
CMD ["php-fpm"]
