#!/bin/sh
# Первый запуск: зависимости, ключ, миграции. Метка storage/.ready — сигнал воркерам, что можно стартовать.
# Каждый шаг пишется в лог: docker compose logs app
set -e
cd /var/www/html

step() { echo ""; echo "==> $*"; }
fail() { echo ""; echo "!!! ОШИБКА на шаге: $CURRENT"; echo "!!! Пришлите вывод: docker compose logs app --tail=100"; }
trap '[ $? -ne 0 ] && fail' EXIT

if [ "$1" = "php-fpm" ]; then
    rm -f storage/.ready

    CURRENT=".env"; step "$CURRENT"
    [ -f .env ] || cp .env.example .env

    if [ ! -f vendor/autoload.php ]; then
        CURRENT="composer install"; step "$CURRENT"
        composer --version
        composer install --no-interaction --prefer-dist --no-progress
    fi

    CURRENT="APP_KEY"; step "$CURRENT"
    grep -q '^APP_KEY=base64' .env || php artisan key:generate --force

    CURRENT="права на storage"; step "$CURRENT"
    mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
             storage/logs storage/app/public storage/app/private bootstrap/cache
    chmod -R ugo+rwX storage bootstrap/cache

    CURRENT="storage:link"; step "$CURRENT"
    [ -L public/storage ] || php artisan storage:link

    CURRENT="migrate"; step "$CURRENT"
    php artisan migrate --force

    CURRENT="справочники"; step "города и категории (если база пустая)"
    php artisan mela:ensure-catalog

    touch storage/.ready
    trap - EXIT
    step "готово → php-fpm"
fi

exec "$@"
