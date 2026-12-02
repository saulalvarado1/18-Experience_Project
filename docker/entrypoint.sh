#!/bin/sh
set -eu
if [ -z "${APP_KEY:-}" ] || [ -z "${DB_PASSWORD:-}" ]; then
    echo 'ERROR: faltan APP_KEY o DB_PASSWORD. Genere la configuración local antes de iniciar.' >&2
    exit 1
fi
# Nunca copia .env.docker ni sustituye APP_KEY de una instalación existente.
mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache
php artisan config:clear --quiet
attempt=0
until php artisan app:database-check --quiet; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 15 ]; then
        echo 'ERROR: PostgreSQL o su esquema no están disponibles. Revise app:database-check y la recuperación documentada.' >&2
        exit 1
    fi
    sleep 2
done
if php artisan list --raw | grep -q '^whatsapp:install '; then
    php artisan db:seed --class=WhatsAppSeeder --force --quiet
fi
php artisan route:clear --quiet
php artisan view:clear --quiet
php artisan storage:link --quiet
echo 'Aplicación lista: conexión y esquema PostgreSQL comprobados.'
exec apache2-foreground
