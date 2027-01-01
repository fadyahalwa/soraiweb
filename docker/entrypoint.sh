#!/usr/bin/env bash
set -euo pipefail

APP_PORT="${PORT:-10000}"

# Sesuaikan port Apache dengan variabel PORT dari Render
sed -ri "s/Listen [0-9]+/Listen ${APP_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan seluruh direktori penyimpanan writable oleh www-data
mkdir -p \
  storage/framework/sessions \
  storage/framework/views \
  storage/framework/cache/data \
  storage/logs \
  storage/documents \
  storage/project_files \
  storage/brand_assets \
  public/uploads/avatars

chown -R www-data:www-data storage public/uploads
chmod -R ug+rwX storage public/uploads

if [[ -n "${APP_KEY:-}" ]]; then
  php artisan config:clear >/dev/null 2>&1 || true
  php artisan config:cache || php artisan config:clear || true
  php artisan route:cache || php artisan route:clear || true
  php artisan view:cache || php artisan view:clear || true
fi

if [[ "${RUN_SEED_ON_BOOT:-false}" == "true" ]]; then
  php artisan db:seed --force || true
fi

chown -R www-data:www-data storage bootstrap/cache public/uploads
chmod -R ug+rwX storage bootstrap/cache public/uploads

exec apache2-foreground
