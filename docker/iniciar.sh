#!/bin/sh
# Sobe a demonstração: o disco do plano grátis é apagado a cada início,
# então o banco é criado do zero e o mercado fictício é carregado de novo.
set -e

if [ -z "$APP_KEY" ]; then
    APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
    export APP_KEY
fi
export APP_URL="${RENDER_EXTERNAL_URL:-${APP_URL:-http://localhost}}"

touch database/database.sqlite
php artisan config:cache
php artisan view:cache
php artisan migrate --force
php artisan mercado:demo

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
