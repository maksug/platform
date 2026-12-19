#!/usr/bin/env bash
#
# Серверный деплой prod-стека.
#
# Запускается из корня клона репозитория на VPS (обычно по SSH из CI,
# см. .github/workflows/deploy.yml):
#   bash deploy.sh <tag>
#
# Что делает:
#   1. git fetch + reset --hard origin/main  — свежие compose-файлы;
#   2. (опционально) логин в GHCR по GHCR_TOKEN;
#   3. docker compose pull                    — образы указанного тега;
#   4. up -d                                  — перезапуск стека (+ воркеры);
#   5. migrate --force                        — миграции БД;
#   6. storage:link + queue:restart           — пост-обработка.
#
# Переменные окружения (опционально):
#   GHCR_TOKEN — PAT с правом read:packages (если пакеты в GHCR приватные)
#   GHCR_USER  — логин GitHub (по умолчанию: github)
#
# .env-файлы (infra/.env и services/core/.env) живут на сервере и git не
# трогает — создаются один раз вручную из *.prod.example.
set -euo pipefail

cd "$(dirname "$0")"

TAG="${1:-latest}"
COMPOSE_FILE="infra/docker-compose.prod.yml"
ENV_FILE="infra/.env"

compose() {
    IMAGE_TAG="$TAG" docker compose -f "$COMPOSE_FILE" --env-file "$ENV_FILE" "$@"
}

echo "==> [1/6] Обновление compose-файлов из git (origin/main)"
git fetch --prune origin
git reset --hard origin/main

if [ ! -f "$ENV_FILE" ]; then
    echo "ОШИБКА: не найден $ENV_FILE. Скопируйте infra/.env.prod.example -> infra/.env и заполните." >&2
    exit 1
fi
if [ ! -f "services/core/.env" ]; then
    echo "ОШИБКА: не найден services/core/.env. Скопируйте services/core/.env.prod.example и заполните." >&2
    exit 1
fi

echo "==> [2/6] Логин в GHCR"
if [ -n "${GHCR_TOKEN:-}" ]; then
    echo "$GHCR_TOKEN" | docker login ghcr.io -u "${GHCR_USER:-github}" --password-stdin
else
    echo "    GHCR_TOKEN не задан — считаем, что образы публичные или login сделан ранее"
fi

echo "==> [3/6] Загрузка образов (тег $TAG)"
compose --profile workers pull

echo "==> [4/6] Запуск стека (core, caddy, pg, redis, kafka + воркеры)"
compose --profile workers up -d --remove-orphans

echo "==> [5/6] Миграции БД"
compose run --rm --no-deps core php artisan migrate --force

echo "==> [6/6] Пост-обработка"
# storage:link идемпотентен: повторный запуск не должен валить деплой
compose run --rm --no-deps core php artisan storage:link || true
# Воркеры перечитывают код только после queue:restart
compose exec -T core php artisan queue:restart || true

echo "==> Готово: тег $TAG"
