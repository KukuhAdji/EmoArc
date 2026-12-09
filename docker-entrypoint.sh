#!/bin/sh
set -e

PORT_TO_USE="${PORT:-8080}"

# Bind Apache dynamically to Railway's injected $PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf

# Refresh compiled Blade views on boot without requiring any database
php artisan view:clear >/dev/null 2>&1 || true

exec apache2-foreground
