#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-7860}"

# Adapt Apache if cloud platform passes a different PORT than 7860
if [ "$PORT_TO_USE" != "7860" ]; then
    sed -ri "s/Listen [0-9]+/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf || true
    sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost \*:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf || true
fi

# Ensure APP_KEY is a valid 32-byte AES-256-CBC key
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
else
    KEY_LEN=$(php -r '
        $k = getenv("APP_KEY");
        if (str_starts_with($k, "base64:")) {
            $d = base64_decode(substr($k, 7), true);
            echo $d === false ? 0 : strlen($d);
        } else {
            echo strlen($k);
        }
    ')
    if [ "$KEY_LEN" != "32" ]; then
        export APP_KEY="base64:$(php -r 'echo base64_encode(substr(hash("sha256", getenv("APP_KEY"), true), 0, 32));')"
    fi
fi

# Clean channel_binding parameter from DB_URL if present (ensures compatibility across libpq versions)
if [ -n "${DB_URL:-}" ]; then
    export DB_URL="$(php -r '$u = getenv("DB_URL"); $u = str_replace(["&channel_binding=require", "?channel_binding=require&", "?channel_binding=require"], ["", "?", ""], $u); echo $u;')"
fi

# Run database migrations & idempotent initial seeder
php artisan migrate --force
php artisan db:seed --force

# Cache configuration, routes, and views for fast production boot
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
