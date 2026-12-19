#!/bin/sh
# Prod-entrypoint: готовит writable-каталоги Laravel, кэширует конфиг
# и запускает переданную команду.
#
# Код и vendor запечены в образ, поэтому каталоги создаются один раз здесь,
# а не bind-mount'ом. config:cache выполняется на старте: значения env
# (из services/core/.env через env_file) должны быть доступны в момент кэша.
#
# route:cache НЕ выполняем: в приложении есть маршруты-замыкания (/, /up),
# которые Laravel не умеет сериализовать.
set -e

cd /var/www/core

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

php artisan config:cache

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

exec "$@"
