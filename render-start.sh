#!/bin/sh

set -e

echo "Ejecutando migraciones..."
php artisan migrate --force

echo "Creando enlace de storage..."
php artisan storage:link || true

echo "Iniciando Laravel..."
exec php artisan serve \
    --host=0.0.0.0 \
    --port="${PORT:-10000}"