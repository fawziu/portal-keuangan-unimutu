#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-80}"

# Adapt Apache to listen on dynamic cloud PORT (Render / Railway / Fly)
sed -ri "s/Listen 80/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf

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

# Create storage symlink if missing
php artisan storage:link --force 2>/dev/null || php artisan storage:link || true

# Run database migrations & idempotent initial seeder
php artisan migrate --force
php artisan db:seed --force

# Cache configuration, routes, and views for fast production boot
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
