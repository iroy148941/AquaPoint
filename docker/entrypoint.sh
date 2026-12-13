#!/bin/sh
# Prepares the app on every start: .env, app key, database tables, demo accounts. Then starts Apache.
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env
if ! grep -q '^APP_KEY=.\+' .env; then
    php artisan key:generate --force
fi

echo "Waiting for the database..."
tries=0
until php artisan migrate --force 2>/tmp/migrate.log; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        echo "Database not ready after 30 tries:"; cat /tmp/migrate.log; exit 1
    fi
    sleep 2
done

php artisan db:seed --force   # safe to repeat: the seeder does nothing when accounts already exist
php artisan package:discover --ansi >/dev/null 2>&1 || true
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
