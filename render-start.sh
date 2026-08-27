#!/bin/sh

set -e

echo "Verificando variables de Cloudinary..."

if [ -n "$CLOUDINARY_CLOUD_NAME" ]; then
    echo "Cloud name OK"
else
    echo "Cloud name FALTA"
fi

if [ -n "$CLOUDINARY_API_KEY" ]; then
    echo "API key OK"
else
    echo "API key FALTA"
fi

if [ -n "$CLOUDINARY_API_SECRET" ]; then
    echo "API secret OK"
else
    echo "API secret FALTA"
fi

echo "Limpiando configuración..."
php artisan optimize:clear || true

echo "Ejecutando migraciones..."
php artisan migrate --force

echo "Creando enlace de storage..."
php artisan storage:link || true

echo "Iniciando Laravel..."
exec php artisan serve \
    --host=0.0.0.0 \
    --port="${PORT:-10000}"