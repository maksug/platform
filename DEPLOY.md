# Деплой на VPS (prod)

Схема: **GitHub Actions** собирает образы, публикует их в **GHCR** и по SSH
раскатывает на VPS через **Docker Compose**. Публичный вход один — **Caddy**
с автоматическим HTTPS (Let's Encrypt).

## Архитектура

```
                 интернет (80/443)
                        │
                   ┌────▼────┐
                   │  caddy  │  TLS, маршрутизация по доменам
                   └─┬──┬──┬─┘
        API_DOMAIN ──┘  │  └── PORTFOLIO_DOMAIN
   (api.example.com)    │        (example.com)
                        │
                ADMIN_DOMAIN
              (admin.example.com)
                        │
        ┌───────────────┼───────────────┐
        ▼               ▼               ▼
   ┌─────────┐     ┌─────────┐    ┌───────────┐
   │  core   │     │  admin  │    │ portfolio │
   │ nginx + │     │ nginx + │    │  nginx +  │
   │ php-fpm │     │ статика │    │  статика  │
   └────┬────┘     └─────────┘    └───────────┘
        │
   ┌────┴────┬─────────┐
   ▼         ▼         ▼
 ┌────┐   ┌───────┐  ┌───────┐
 │ pg │   │ redis │  │ kafka │   (наружу порты не публикуются)
 └────┘   └───────┘  └───────┘
```

- **core** — образ с nginx + php-fpm внутри (порт 80); наружу порт не публикуется.
- **admin / portfolio** — образы с nginx, раздающие собранную Vite-статику.
- **pg / redis / kafka** — только внутри docker-сети `foundation`.
- **caddy** — единственный публичный контейнер (80/443).

Отличия от dev-контура: нет bind-mount исходников, dev-серверов, Xdebug,
Adminer, Mailpit; порты БД/Redis/Kafka наружу не открыты.

## Файлы, добавленные в репозиторий

| Файл | Назначение |
|---|---|
| [`services/core/Dockerfile.prod`](services/core/Dockerfile.prod) | prod-образ API (nginx + php-fpm, код в образе) |
| [`services/core/docker/entrypoint.prod.sh`](services/core/docker/entrypoint.prod.sh) | подготовка каталогов + `config:cache` на старте |
| [`services/core/docker/start-web.sh`](services/core/docker/start-web.sh) | запуск php-fpm + nginx в одном контейнере |
| [`services/core/docker/nginx.prod.conf`](services/core/docker/nginx.prod.conf) | nginx внутри образа API |
| [`services/core/docker/php.prod.ini`](services/core/docker/php.prod.ini) | php.ini для прода (opcache, без xdebug) |
| [`services/core/docker/fpm-pool.prod.conf`](services/core/docker/fpm-pool.prod.conf) | php-fpm pool (loopback, прод-настройки) |
| [`frontend/admin/Dockerfile.prod`](frontend/admin/Dockerfile.prod) | сборка статики админки → nginx |
| [`frontend/portfolio/Dockerfile.prod`](frontend/portfolio/Dockerfile.prod) | сборка статики portfolio → nginx |
| [`infra/docker-compose.prod.yml`](infra/docker-compose.prod.yml) | платформа prod (caddy, pg, redis, kafka) |
| `services/core/compose.prod.yml`, `frontend/*/compose.prod.yml` | фрагменты сервисов (подключаются через `include:`) |
| [`infra/caddy/Caddyfile`](infra/caddy/Caddyfile) | маршрутизация доменов + авто-TLS |
| [`infra/.env.prod.example`](infra/.env.prod.example) | шаблон infra-окружения (compose) |
| [`services/core/.env.prod.example`](services/core/.env.prod.example) | шаблон окружения Laravel |
| [`deploy.sh`](deploy.sh) | серверный скрипт раскатки |
| [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) | CI/CD: build → GHCR → SSH deploy |

## Требования к VPS

- Linux, установлен Docker Engine + Compose plugin v2.
- Открыты порты **22** (SSH), **80** и **443** (Caddy).
- 3 DNS A-записи указывают на IP VPS:
  `API_DOMAIN`, `ADMIN_DOMAIN`, `PORTFOLIO_DOMAIN`.
- Доступ по SSH-ключу (пароль не используется).

## Первичная настройка сервера

```bash
# 1. Docker (пример для Debian/Ubuntu)
curl -fsSL https://get.docker.com | sh
sudo usermod -aG docker "$USER"   # затем перелогиниться

# 2. Клон репозитория (в /opt/foundation или свой путь)
sudo mkdir -p /opt/foundation && sudo chown "$USER" /opt/foundation
git clone git@github.com:<owner>/<repo>.git /opt/foundation

# 3. Файлы окружения (секреты, git их не трогает)
cd /opt/foundation
cp infra/.env.prod.example infra/.env
cp services/core/.env.prod.example services/core/.env
# отредактировать оба: домены, POSTGRES_PASSWORD, APP_URL, FRONTEND_URL, SMTP

# 4. APP_KEY для Laravel
docker run --rm -v "$PWD/services/core:/app" -w /app php:8.5-cli \
  php -r "echo 'base64:'.base64_encode(random_bytes(32));"
# полученное значение вписать в services/core/.env -> APP_KEY

# 5. Логин в GHCR (если пакеты приватные) — один раз
echo "<PAT с read:packages>" | docker login ghcr.io -u <github-user> --password-stdin
```

> Приватный репозиторий: заведите **read-only deploy key** и используйте
> SSH-remote (`git@github.com:...`), иначе `git fetch` на сервере не пройдёт.
> Как вариант — сделайте пакеты в GHCR публичными, тогда шаг 5 не нужен.

## Настройка GitHub

**Settings → Variables → Actions**

| Имя | Пример | Назначение |
|---|---|---|
| `VITE_API_URL` | `https://api.example.com/api/v1` | базовый URL API, вшивается в сборку фронтендов |

**Settings → Secrets → Actions**

| Имя | Назначение |
|---|---|
| `DEPLOY_HOST` | IP или домен VPS |
| `DEPLOY_USER` | SSH-пользователь |
| `DEPLOY_SSH_KEY` | приватный SSH-ключ (весь текст, включая `BEGIN/END`) |
| `DEPLOY_PATH` | каталог клона на сервере, напр. `/opt/foundation` |
| `DEPLOY_PORT` | SSH-порт (необязательно; по умолчанию 22) |
| `GHCR_TOKEN` | PAT с `read:packages` (необязательно; если пакеты приватные) |

Публичный ключ, соответствующий `DEPLOY_SSH_KEY`, добавьте в
`~/.ssh/authorized_keys` пользователя `DEPLOY_USER` на сервере.

**Settings → Environments**: создайте окружение `production`
(можно включить required reviewers, чтобы деплой требовал подтверждения).

## Что делает pipeline

1. `meta` — вычисляет имя namespace GHCR в нижнем регистре.
2. `build-core` — собирает и пушит `…/foundation-core:<sha>` и `:latest`.
3. `build-admin` — генерирует `schema.d.ts` из контракта, собирает и пушит образ.
4. `build-portfolio` — собирает и пушит образ.
5. `deploy` — по SSH выполняет на сервере `bash deploy.sh <sha>`:
   `git reset --hard origin/main` → `compose pull` → `up -d` →
   `migrate --force` → `storage:link` → `queue:restart`.

Триггеры: push в `main` и ручной запуск (`workflow_dispatch`).
Конкурентность `deploy-production` выстраивает деплои в очередь.

## Первый деплой

1. Заполните `VITE_API_URL` и секреты (см. выше).
2. Закоммитьте изменения и запушьте в `main` — pipeline запустится сам.
3. Или запустите вручную: **Actions → deploy → Run workflow**.

Проверка после деплоя:

```bash
curl -fsS https://api.example.com/up        # 200
curl -fsS https://api.example.com/api/v1/me # 401 без токена
```

## Откат

Образы тегируются git-sha, поэтому откат — это деплой предыдущего тега:

```bash
cd /opt/foundation
git log --oneline -5                 # найти нужный коммит
git reset --hard <commit>
bash deploy.sh <commit-sha>
```

Либо на сервере: `IMAGE_TAG=<sha> docker compose -f infra/docker-compose.prod.yml --env-file infra/.env up -d`.

## Обслуживание

```bash
# Логи
docker compose -f infra/docker-compose.prod.yml logs -f --tail=100 core

# Статус
docker compose -f infra/docker-compose.prod.yml ps

# Бэкап БД
docker compose -f infra/docker-compose.prod.yml exec -T pg \
  pg_dump -U api api | gzip > backup-$(date +%F).sql.gz

# Ручная миграция
docker compose -f infra/docker-compose.prod.yml run --rm --no-deps core \
  php artisan migrate --force
```

## Безопасность

- Секреты только в `infra/.env` и `services/core/.env` на сервере — не в git
  (проверка: `git ls-files | findstr /i ".env"` → только `*.example`).
- Порты БД/Redis/Kafka наружу не публикуются.
- Единственный публичный сервис — Caddy (80/443).
- SSH: только по ключу, желательно сменить порт и ограничить firewall.
- Обновите `POSTGRES_PASSWORD` и `APP_KEY` перед первым запуском.

## Локальная проверка prod-образов

```bash
# API
docker build -f services/core/Dockerfile.prod -t foundation-core:test services/core

# Фронтенды (schema.d.ts должен быть сгенерирован)
docker build -f frontend/admin/Dockerfile.prod \
  --build-arg VITE_API_URL=http://localhost:8000/api/v1 -t foundation-admin:test frontend/admin

docker build -f frontend/portfolio/Dockerfile.prod \
  --build-arg VITE_API_URL=http://localhost:8000/api/v1 -t foundation-portfolio:test frontend/portfolio

# Проверка конфигурации compose (нужны .env из *.prod.example)
docker compose -f infra/docker-compose.prod.yml --env-file infra/.env config
```
