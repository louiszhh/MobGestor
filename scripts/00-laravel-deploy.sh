#!/usr/bin/env bash
set -e

echo "Instalando dependencias do composer..."
composer install --no-dev --working-dir=/var/www/html --optimize-autoloader --no-interaction

echo "Gerando cache de configuracao..."
php artisan config:cache

echo "Gerando cache de rotas..."
php artisan route:cache

echo "Gerando cache de views..."
php artisan view:cache

echo "Executando migrations pendentes..."
php artisan migrate --force
