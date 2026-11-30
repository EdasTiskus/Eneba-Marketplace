#!/bin/sh
# Runs every time the container starts on Render.
set -e  # stop immediately if any command fails

# Render tells us which port to listen on via $PORT (defaults to 10000).
export PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf

# Cache config and routes into single PHP files for speed.
# Must run at startup (not build time) because env vars only exist at runtime.
php artisan config:cache
php artisan route:cache

# Apply any new database migrations. --force is required in production.
php artisan migrate --force

# Optional demo data. Only when SEED_DEMO_DATA=true is set on Render.
# The seeder skips itself if products already exist, so restarts are safe.
if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    php artisan db:seed --force
fi

# Hand over to Apache in the foreground (keeps the container alive).
exec apache2-foreground
