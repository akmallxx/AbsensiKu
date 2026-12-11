#!/bin/sh
set -eu

# Ensure persistent volume mount subdirectories exist and belong to www-data
mkdir -p \
    /run/nginx \
    /var/www/html/writable/cache \
    /var/www/html/writable/logs \
    /var/www/html/writable/session \
    /var/www/html/writable/uploads \
    /var/www/html/writable/uploads/reimbursements \
    /var/www/html/public/uploads/logos \
    /var/www/html/public/uploads/stamps \
    /var/www/html/public/uploads/signatures \
    /var/www/html/public/uploads/faces \
    /var/www/html/public/profile

chown -R www-data:www-data \
    /var/www/html/writable \
    /var/www/html/public/uploads \
    /var/www/html/public/profile

# Execute one-off CLI commands (e.g. `php spark migrate --all`) directly
if [ "$#" -gt 0 ]; then
    exec "$@"
fi

php-fpm -F &
FPM_PID=$!

nginx -g 'daemon off;' &
NGINX_PID=$!

graceful_shutdown() {
    echo "[entrypoint] Graceful drain initiated..."
    nginx -s quit || true
    kill -QUIT "$FPM_PID" 2>/dev/null || true
    wait "$NGINX_PID" 2>/dev/null || true
    wait "$FPM_PID" 2>/dev/null || true
    exit 0
}

trap graceful_shutdown TERM QUIT INT

# Exit if either process dies unexpectedly
while kill -0 "$FPM_PID" 2>/dev/null && kill -0 "$NGINX_PID" 2>/dev/null; do
    sleep 1
done

graceful_shutdown
