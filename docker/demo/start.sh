#!/bin/sh
set -eu

# Render supplies the canonical HTTPS URL. The local HTTP exception is for smoke tests.
export APP_URL="${RENDER_EXTERNAL_URL:-${APP_URL:-http://127.0.0.1:10000}}"
if [ -z "${APP_KEY:-}" ]; then
    APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
    export APP_KEY
fi

runuser -u www-data -- touch "$DB_DATABASE"
runuser -u www-data -- php artisan migrate --force --no-interaction
exec apache2-foreground
