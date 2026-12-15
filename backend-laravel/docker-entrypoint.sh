#!/bin/sh
set -e

# Crear directorios y asignar permisos
mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache bootstrap/cache database
touch database/database.sqlite
chmod -R 777 storage bootstrap/cache database

# Crear archivo .env si no existe
if [ ! -f .env ]; then
    touch .env
fi

# Escribir variables
if [ -n "$APP_KEY" ]; then
    echo "APP_KEY=$APP_KEY" > .env
fi

if [ -n "$APP_ENV" ]; then
    echo "APP_ENV=$APP_ENV" >> .env
fi

if [ -n "$APP_DEBUG" ]; then
    echo "APP_DEBUG=$APP_DEBUG" >> .env
fi

if [ -n "$SPECIALIST_REGISTRATION_CODE" ]; then
    printf 'SPECIALIST_REGISTRATION_CODE=%s\n' "$SPECIALIST_REGISTRATION_CODE" >> .env
fi

echo "DB_CONNECTION=sqlite" >> .env
echo "DB_DATABASE=/var/www/html/database/database.sqlite" >> .env

# Limpiar caché y ejecutar migraciones
php artisan config:clear
php artisan migrate --force || true

echo "Iniciando servidor de Melascan..."
exec php artisan serve --host=0.0.0.0 --port=8000
