#!/bin/bash
# Runs each time the container starts, also when a sleeping site wakes up.
set -e

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is missing. See .env.production.example." >&2
    exit 1
fi

php artisan config:cache
# Does nothing when the database is up to date.
php artisan migrate --force

# The queue worker, beside the website. It stops after an hour, or if it
# crashes, and this starts a fresh one.
while true; do
    php artisan queue:work --tries=3 --timeout=60 --memory=128 --max-time=3600 || true
    sleep 2
done &

# Sample listings, if asked for. In the background, so the site opens
# meanwhile. Does nothing when they are already there.
if [ "$DEMO_DATA" = "true" ]; then
    php artisan db:seed --class=DemoSeeder --force &
fi

# "exec" makes Apache the main process: the container lives as long as it does.
exec apache2-foreground
