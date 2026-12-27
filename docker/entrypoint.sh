#!/bin/sh
set -e

cd /var/www/html

# Ensure writable Laravel runtime directories exist
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    /run/nginx

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Ensure APP_KEY is set (auto-generate & persist across container restarts if omitted)
if [ -z "${APP_KEY:-}" ]; then
    KEY_FILE="/var/www/html/storage/app/.app_key"
    if [ -f "$KEY_FILE" ] && [ -s "$KEY_FILE" ]; then
        APP_KEY="$(cat "$KEY_FILE")"
        export APP_KEY
        echo "[entrypoint] Loaded persisted APP_KEY from storage/app/.app_key"
    else
        APP_KEY="$(php artisan key:generate --show --no-interaction)"
        export APP_KEY
        printf '%s' "$APP_KEY" > "$KEY_FILE"
        chown www-data:www-data "$KEY_FILE"
        chmod 600 "$KEY_FILE"
        echo "[entrypoint] WARNING: APP_KEY was empty; generated and saved to storage/app/.app_key. Set APP_KEY explicitly in production."
    fi
fi

# Wait for MySQL when DB_CONNECTION=mysql
if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    echo "[entrypoint] Waiting for MySQL at ${DB_HOST:-db}:${DB_PORT:-3306}..."
    MAX_TRIES=60
    TRY=0
    until php -r '
        $host = getenv("DB_HOST") ?: "db";
        $port = getenv("DB_PORT") ?: "3306";
        $db   = getenv("DB_DATABASE") ?: "klinik";
        $user = getenv("DB_USERNAME") ?: "root";
        $pass = getenv("DB_PASSWORD") ?: "";
        try {
            new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 2]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        TRY=$((TRY + 1))
        if [ "$TRY" -ge "$MAX_TRIES" ]; then
            echo "[entrypoint] ERROR: Timed out waiting for MySQL after ${MAX_TRIES} attempts."
            exit 1
        fi
        sleep 1
    done
    echo "[entrypoint] MySQL is ready."
fi

# Ensure public storage symlink exists
php artisan storage:link --force >/dev/null 2>&1 || true

# Run database migrations if enabled
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "[entrypoint] Running database migrations..."
    php artisan migrate --force --no-interaction
fi

# Seed demo data once when users table is empty (idempotent)
if [ "${SEED_ON_EMPTY:-false}" = "true" ]; then
    USER_COUNT="$(php -r '
        require "vendor/autoload.php";
        $app = require_once "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo (int) Illuminate\Support\Facades\DB::table("users")->count();
    ' 2>/dev/null || echo "0")"
    if [ "$USER_COUNT" = "0" ]; then
        echo "[entrypoint] Database is empty; running db:seed..."
        php artisan db:seed --force --no-interaction
    else
        echo "[entrypoint] Database already contains ${USER_COUNT} user(s); skipping db:seed."
    fi
fi

# Optimize caches in production
if [ "${APP_ENV:-production}" = "production" ]; then
    echo "[entrypoint] Caching config, routes, and views..."
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
    php artisan view:cache --no-interaction
fi

exec "$@"
