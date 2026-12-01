# Multi-stage build: Node stage untuk build assets
FROM node:20 AS node-builder

ARG APP_BUILD_ID
ARG RENDER_GIT_COMMIT

WORKDIR /app
COPY workspace/package*.json ./
RUN npm ci --legacy-peer-deps --no-audit --no-fund
RUN npm install @rollup/rollup-linux-x64-gnu --save-optional --legacy-peer-deps || true
COPY workspace/. .
RUN if [ -z "$APP_BUILD_ID" ]; then \
        echo "APP_BUILD_ID wajib diisi; jalankan docker compose dengan --env-file workspace/.env" >&2; \
        exit 1; \
    fi \
    && BUILD_ID="$APP_BUILD_ID" \
    && printf '%s\n' "$BUILD_ID" > /tmp/build-id \
    && export APP_BUILD_ID="$BUILD_ID" \
    && rm -rf node_modules/.vite \
    && rm -rf public/build \
    && npm run build

# PHP stage untuk aplikasi utama
FROM php:8.5.13-fpm

ARG APP_BUILD_ID
ARG RENDER_GIT_COMMIT

ENV APP_BUILD_ID=${APP_BUILD_ID}
LABEL org.opencontainers.image.version=${APP_BUILD_ID}

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git unzip curl libpq-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql zip gd mbstring intl bcmath pcntl exif \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Configure PHP upload settings
RUN echo "upload_max_filesize = 12M" > /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size = 12M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit = 1024M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/workspace-app

# Install Composer
# RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Atau cara 2: copy dari image resmi
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Copy application files (exclude .env for security)
COPY workspace/. .

# Pastikan public/build hanya berisi output Vite dari node-builder stage.
RUN rm -rf public/build

# Copy built assets from node-builder stage after application files so stale
# source build artifacts can never overwrite the fresh generated build.
COPY --from=node-builder /app/public/build ./public/build

COPY --from=node-builder /tmp/build-id /tmp/build-id

# Generate build version for Laravel and Nginx-served public metadata.
RUN BUILD_ID="$(cat /tmp/build-id)" \
    && printf '%s\n' "$BUILD_ID" > bootstrap/build-id \
    && printf '%s\n' "$BUILD_ID" > public/build-version.txt \
    && echo "APP_BUILD_ID=$BUILD_ID"

# `Core\\` in composer.json resolves to ../core/src from this application directory.
COPY core/ /var/www/core/

# Install exactly the dependencies committed in composer.lock.
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader

# Copy startup script
COPY workspace/entrypoint.sh /entrypoint.sh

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
