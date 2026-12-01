#!/bin/bash

# Entrypoint script untuk Laravel di Render.com
if [ -z "${APP_BUILD_ID:-}" ] && [ -f bootstrap/build-id ]; then
    APP_BUILD_ID="$(cat bootstrap/build-id)"
    export APP_BUILD_ID
fi

echo "========================================="
echo "Starting Basilindo Workspace Application"
echo "========================================="

# Debug environment variables
echo ""
echo "Environment Variables Debug:"
echo "APP_ENV: $APP_ENV"
echo "APP_URL: $APP_URL"
echo "APP_BUILD_ID: $APP_BUILD_ID"
echo "APP_URL_RESTRICTED_HTTPS: $APP_URL_RESTRICTED_HTTPS"
echo "SESSION_DRIVER: $SESSION_DRIVER"
echo "SESSION_DOMAIN: $SESSION_DOMAIN"
echo "SESSION_SECURE_COOKIE: $SESSION_SECURE_COOKIE"
echo "DB_CONNECTION: $DB_CONNECTION"
echo "DB_HOST: $DB_HOST"
echo "DB_DATABASE: $DB_DATABASE"

# Check if APP_KEY is set
echo ""
echo "Checking APP_KEY..."
if [ -z "$APP_KEY" ]; then
    echo "ERROR: APP_KEY is not set!"
    echo "Generating new APP_KEY..."
    php artisan key:generate --force
else
    echo "APP_KEY is set and configured"
fi

# Clear cache untuk memastikan environment variables terbaca
echo ""
echo "Clearing Laravel caches..."
# Hapus file cache packages yang mungkin berisi referensi ke package lama
rm -f bootstrap/cache/packages.php
rm -f bootstrap/cache/services.php
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Optimize config, route, dan view untuk production
echo ""
echo "Optimizing Laravel caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations
#echo "\n🗄️ Running database migrations..."
#php artisan migrate --force

# Test database connection and session table
echo ""
echo "Testing database and session table..."
php -r "
try {
    \$host = getenv('DB_HOST');
    \$port = getenv('DB_PORT');
    \$dbname = getenv('DB_DATABASE');
    \$username = getenv('DB_USERNAME');
    \$password = getenv('DB_PASSWORD');

    \$pdo = new PDO('pgsql:host='.\$host.';port='.\$port.';dbname='.\$dbname, \$username, \$password);
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo 'Database connection: SUCCESS';

} catch (Exception \$e) {
    echo 'Database/Session error: ' . \$e->getMessage() . PHP_EOL;
    exit(1);
}
"

# Test Laravel configuration
echo ""
echo "Final Laravel configuration check..."
echo "App Name: $(php artisan config:show app.name 2>/dev/null || echo 'Error reading config')"
echo "App Environment: $(php artisan config:show app.env 2>/dev/null || echo 'Error reading config')"
echo "App URL: $(php artisan config:show app.url 2>/dev/null || echo 'Error reading config')"
echo "App Build ID: $(php artisan config:show app.build_id 2>/dev/null || echo 'Error reading config')"
echo "Session Driver: $(php artisan config:show session.driver 2>/dev/null || echo 'Error reading config')"
echo "Session Domain: $(php artisan config:show session.domain 2>/dev/null || echo 'null (auto-detect)')"
echo "Session Secure: $(php artisan config:show session.secure 2>/dev/null || echo 'Error reading config')"
echo "Session Cookie: $(php artisan config:show session.cookie 2>/dev/null || echo 'Error reading config')"

# Check storage permissions
echo ""
echo "Checking storage permissions..."
ls -la storage/
ls -la storage/framework/

echo ""
echo "========================================="
echo "Starting Laravel server on 0.0.0.0:8000"
echo "Debug endpoints:"
echo "  - /debug-session - Session configuration"
echo "  - /test-csrf - CSRF token testing"
echo "========================================="

# Start Laravel server, php artisan serve tidak digunakan di production
# php artisan serve --host=0.0.0.0 --port=8000
exec "$@"
