# Foundation Core API — правила для агентов

Laravel-сервис, отдающий REST API. Каталог самодостаточен: после
`git subtree split --prefix=services/core` он становится отдельным репозиторием,
а этот файл — его корневым документом.

## 📦 Стек и версии
- **Framework**: Laravel 13.42 (API-only, `install:api`)
- **Auth**: Laravel Sanctum 4 (Bearer-токены)
- **RBAC**: spatie/laravel-permission 8.5 (роли в БД, guard `web`)
- **PHP**: 8.5 (FPM, Alpine), образ `foundation/core:dev`
- **БД**: PostgreSQL 18 (Alpine)
- **Кэш/Очереди**: Redis 8 (Alpine)
- **Тесты**: Pest 4.7 (поверх PHPUnit 12), `RefreshDatabase`, БД `api_test`
- **Качество кода**: Larastan 3.15 (level 6), Pint 1.32 (preset `laravel`)

## 🏛 Архитектура: монолит со слоем Services

**Не модульный монолит, не микросервисы** — классический Laravel с чётким разделением:

| Слой | Путь | Назначение |
|---|---|---|
| HTTP | `app/Http/Controllers/Api/V1/` | Тонкий адаптер: FormRequest → Action → Resource |
| Request | `app/Http/Requests/` | Валидация через FormRequest |
| Resource | `app/Http/Resources/` | Сериализация ответа |
| Action | `app/Actions/` | Оркестратор сценария: вызывает сервисы, возвращает DTO |
| Service | `app/Services/` | Бизнес-правила: проверка кредов, генерация токенов |
| Data | `app/Data/` | DTO (типизированные данные между слоями) |
| Exception | `app/Exceptions/` | Доменные исключения |
| Model | `app/Models/` | Eloquent, без бизнес-логики |
| Support | `app/Support/` | Базовые классы, хелперы |

**Правила:**
- Action ≠ Service. Action — сценарий (LoginAction), Service — переиспользуемое правило (TokenService).
- Контроллер не содержит бизнес-логики, не знает про `Hash::check()`.
- Сервисы возвращают DTO, не массивы.
- Доменные исключения конвертируются в HTTP-ответ через `bootstrap/app.php`.
- API-версия в пути: `/api/v1/...`.

## 🧱 Границы сервиса
- Сервис **не импортирует** код соседних сервисов и **не правит** `infra/` и `contracts/`.
- Контракт API — в `contracts/openapi.yaml`; изменение эндпоинта = изменение контракта.
- Версия API — в пути: `/api/v1/...`. Ломающие изменения — только новая major-версия.
- Секреты БД, Redis, SMTP не покидают сервис: фронтенду они не передаются.

## 🗂 Внутренняя структура
```
app/
├── Actions/              # оркестраторы сценариев
│   ├── Auth/
│   │   ├── LoginAction.php    # вызывает TokenService->issue()
│   │   └── LogoutAction.php   # вызывает TokenService->revoke()
│   ├── Roles/            # CRUD ролей
│   └── Users/            # CRUD пользователей + AssignRoleAction
├── Data/                 # DTO
│   └── IssuedTokenData.php
├── Exceptions/           # доменные исключения
│   ├── InvalidCredentialsException.php
│   ├── RoleInUseException.php        # удаление назначенной роли -> 409
│   └── UserRoleRequiredException.php # пустая роль -> 422
├── Http/
│   ├── Controllers/
│   │   └── Api/V1/
│   │       ├── AuthTokenController.php  # POST/DELETE /api/v1/auth/token
│   │       ├── MeController.php         # GET /api/v1/me
│   │       ├── UserController.php       # /api/v1/users, PUT /users/{user}/role
│   │       └── RoleController.php       # /api/v1/roles
│   ├── Middleware/
│   ├── Requests/
│   │   ├── Auth/
│   │   │   └── IssueTokenRequest.php
│   │   ├── Roles/
│   │   └── Users/                       # Store/Update/Index/AssignRole
│   └── Resources/
│       ├── RoleResource.php
│       └── UserResource.php             # поле `role` (одна роль)
├── Models/
│   ├── User.php             # + HasRoles (spatie)
│   ├── Role.php             # extends пакета + SoftDeletes
│   └── Permission.php       # extends пакета + SoftDeletes
├── Providers/
├── Services/             # бизнес-правила
│   ├── Auth/
│   │   └── TokenService.php   # issue(), revoke()
│   └── Users/
│       ├── UserService.php      # create() с обязательной ролью, update(), delete()
│       └── UserRoleService.php  # assign(): одна роль, замена текущей
└── Support/
    └── Actions/
        └── Action.php         # базовый класс
```

**Цепочка запроса:**
```
POST /api/v1/auth/token
  → AuthTokenController::store()
    → IssueTokenRequest (валидация)
    → LoginAction::handle()
      → TokenService::issue()
        → Hash::check() → InvalidCredentialsException
        → $user->createToken()
      → IssuedTokenData (DTO)
    → UserResource (сериализация)
  → 201 {token, token_type, user}
```

- Тесты повторяют структуру: `tests/Feature/Api/` (HTTP), `tests/Feature/Services/` (бизнес-логика).
- `tests/Unit/` — для чистых классов без Laravel-контекста (ValueObjects, Enums).

## ⚙️ Окружение
- `.env` — только Laravel, не коммитится; шаблон `.env.example`.
- `.env.testing` — тестовая БД `api_test`; шаблон `.env.testing.example`.
- `DB_*` должны совпадать с `POSTGRES_*` в `infra/.env`; проверка: `.\dev.ps1 env-check`.
- `FRONTEND_URL` — origin фронтенда для CORS (`config/cors.php`); несколько значений — через запятую.
- `.env` **не** передаётся через `env_file` в compose — Laravel читает файл сам.
- Тесты идут на PostgreSQL, а не sqlite: нужна pg-специфика (citext, jsonb, регистр).

## 🧪 Тесты и качество кода
- Pest 4.7, `RefreshDatabase` включён для `Feature`.
- Larastan level 6, пути `app/ database/ routes/`; тесты в анализ не входят (Pest-плагин есть только для Pest 5).
- Pint preset `laravel`, конфиг `pint.json`.
- Полный прогон: `.\dev.ps1 qa` или `composer qa` (lint + stan + test).
- **Контракт**: `composer openapi` (или `.\dev.ps1 openapi`) экспортирует схему в `storage/app/openapi.json` и обновляет снимок `contracts/generated/openapi.json`. Расхождение с `contracts/openapi.yaml` ловит CI.

## 🐳 Docker и образ
- `Dockerfile`: `php:8.5-fpm-alpine` + `pdo_pgsql`, `bcmath`, `exif`, `pcntl`, `zip`, `intl`, `redis`, `xdebug`.
- Расширения ставятся **отдельными `RUN`**: параллельная сборка ломает общий каталог модулей.
- `docker/entrypoint.sh` чинит права на `storage/` и `bootstrap/cache` после bind-mount Windows.
- Воркеры `core-queue` и `core-scheduler` — профиль `workers`, в базовом стеке не стартуют.
- `vendor/` и composer-кэш — именованные тома, не bind-mount. Фронтенда у сервиса нет: это API-only, `node_modules` не нужен.

## 🛠 Известные особенности и исправления
| Проблема | Решение |
|---|---|
| `docker-php-ext-install` падает при параллельной сборке нескольких расширений (`cp: can't stat 'modules/*'`) | Вызовы разделены по отдельным `RUN` слоям |
| `apk del` удалял runtime-библиотеки (`libpq`, `libicuio`, `libzip`) | Runtime-пакеты вынесены в отдельный `apk add` до `.build-deps` |
| PostgreSQL 18 сменил схему данных | Том монтируется в `/var/lib/postgresql`, а не `/var/lib/postgresql/data` |
| Healthcheck PG не видит переменные из `env_file` | Использован escape `$$POSTGRES_USER` в `CMD-SHELL` |
| `sockets` не собирался на Alpine 8.5 | Убран из сборки (встроен в PHP 8+, Laravel не требует) |
| Xdebug включён в образ, но отключён по умолчанию | `XDEBUG_MODE=off` в `.env`; для отладки — `debug` или `develop` |
| `MissingAppKeyException` при живом `APP_KEY` в `.env` | `.env` не передаётся через `env_file`: пустой `APP_KEY` на старте перекрыл бы файл |
| 500 `tempnam(): file created in the system's temporary directory` | `storage/` и `bootstrap/cache` приходят как `root:root`; entrypoint делает `chown`/`chmod` |
| Предупреждение `JIT is incompatible with third-party extensions` | `opcache.jit=disable` + `opcache.jit_buffer_size=0` |
| Larastan ругается на `UserFactory::definition()` | PHPDoc `array<model-property<User>, mixed>` |
| `pest-plugin-phpstan` не ставится | Существует только для Pest 5; для Pest 4 тесты исключены из PHPStan |
| Расхождение `DB_*` между `infra/.env` и `services/core/.env` | Даёт `password authentication failed`; проверка `.\dev.ps1 env-check` |
| `Schema::statement()` отсутствует в `PostgresBuilder` | Сырой SQL в миграции — через `DB::statement()` |
| Пакет spatie не регистрирует middleware-алиасы | Алиасы `role`/`permission`/`role_or_permission` добавлены в `bootstrap/app.php` |
| Уникальность `name + guard_name` конфликтует с soft delete | Частичный индекс PostgreSQL: `... where deleted_at is null` (миграция permission_tables) |
| `tests/Unit` пустая — git её не хранит, Pest падает | В каталоге лежит `.gitkeep` |
| `role:admin` на sanctum-запросе ищет роль на guard `sanctum` | `auth:sanctum` вызывает `Auth::shouldUse('sanctum')` и меняет `auth.defaults.guard`; guard ролей зафиксирован (`Role::GUARD`, `User::$guard_name`) |
| Второй `syncRoles`/`assignRole` для пользователя падает на индексе | Инвариант «одна роль»: назначать только через `UserRoleService::assign()` (замена), а не добавление |

## 🗺 Маршруты и эндпоинты
| Метод | URI | Статус |
|---|---|---|
| GET | `/up` | health-check Laravel (200) |
| GET | `/` | JSON-заглушка `{name, status, api}` (200) |
| POST | `/api/v1/auth/token` | выдача Bearer-токена, `throttle:6,1` (201 / 422 / 429) |
| DELETE | `/api/v1/auth/token` | отзыв текущего токена, `auth:sanctum` (204 / 401) |
| GET | `/api/v1/me` | текущий пользователь, `auth:sanctum` (200 / 401) |
| GET | `/api/v1/users` | список пользователей, поиск `search`, пагинация (200 / 401) |
| POST | `/api/v1/users` | создание пользователя, `role` обязательна (201 / 401 / 422) |
| GET | `/api/v1/users/{user}` | один пользователь (200 / 401 / 404) |
| PUT | `/api/v1/users/{user}` | обновление данных, без роли (200 / 401 / 404 / 422) |
| DELETE | `/api/v1/users/{user}` | мягкое удаление (204 / 401 / 404) |
| PUT | `/api/v1/users/{user}/role` | замена единственной роли, роль `admin` (200 / 401 / 403 / 404 / 422) |
| GET | `/api/v1/roles` | список ролей, поиск `search`, пагинация (200 / 401) |
| POST | `/api/v1/roles` | создание роли (201 / 401 / 422) |
| GET | `/api/v1/roles/{role}` | одна роль (200 / 401 / 404) |
| PUT | `/api/v1/roles/{role}` | переименование роли (200 / 401 / 404 / 422) |
| DELETE | `/api/v1/roles/{role}` | мягкое удаление, `409` если роль назначена (204 / 401 / 404 / 409) |

Версия API — в пути. Контракт — `contracts/openapi.yaml`. Ошибки — `{"message": ...}`,
ошибки валидации — `{"message": ..., "errors": {...}}`. Cookie-сессии не используются:
только Bearer-токены, поэтому CORS без credentials.

## 🔐 Роли и доступ (RBAC)

- Реализация — `spatie/laravel-permission` 8.5. Роли хранятся в БД (`roles`,
  `model_has_roles`), **количество ролей расширяется данными**: новая роль —
  запись в таблице или элемент `RoleSeeder::ROLES`, код менять не нужно.
- **Инвариант: у пользователя ровно одна роль, и она обязательна.**
  - На уровне схемы — частичный уникальный индекс
    `model_has_roles_single_role_per_user_unique` по `(model_type, model_id)`
    для `App\Models\User` (миграция `enforce_single_user_role`). Вторую роль
    вставить нельзя, даже в обход приложения.
  - На уровне приложения — `App\Services\Users\UserRoleService::assign()`:
    назначение всегда заменяет роль (`syncRoles`), пустая роль даёт
    `UserRoleRequiredException` → `422` с ошибкой поля `role`.
  - Создание пользователя идёт через `UserService::create($attributes, $role)`
    в транзакции: пользователь без роли не появляется. Роль обязательна
    в `POST /api/v1/users`.
  - Роль меняется отдельным эндпоинтом `PUT /api/v1/users/{user}/role`
    (тело `{role}`), а не полем в `PUT /api/v1/users/{user}`.
  - `DELETE /api/v1/roles/{role}` отдаёт `409`, если роль назначена: удаление
    оставило бы пользователей без роли (`RoleInUseException`).
- Guard ролей — **`web`**, зафиксирован константой `Role::GUARD` и свойством
  `$guard_name` у `User`. В рантайме `auth.defaults.guard` подменяется на
  `sanctum` (middleware `auth:sanctum` → `Auth::shouldUse()`), поэтому guard
  нельзя читать из конфига внутри запроса.
- Базовые роли: `user`, `admin` (guard `web`), накатываются
  `php artisan db:seed --class=RoleSeeder` (идемпотентно, `findOrCreate`).
  `Role::DEFAULT_ROLE = 'user'` — роль, которую получает пользователь из
  фабрики/сида без явного выбора (`User::factory()->role('admin')` — явный выбор).
- **Анонимной роли нет**: аноним — это запрос без Bearer-токена. Доступ анонима
  определяется маршрутом без middleware `auth:sanctum` (пример: `POST /api/v1/auth/token`),
  а не записью в таблице ролей.
- Проверки: `$user->hasRole('admin')`, `hasAnyRole([...])`; для HTTP — алиасы
  `role:` / `permission:` / `role_or_permission:` (зарегистрированы в
  `bootstrap/app.php`; пакет их не добавляет) или макросы маршрутов
  `Route::role('admin')`, `Route::permission('...')`.
- Middleware ролей отдаёт **403** (`UnauthorizedException` — HttpException),
  отсутствие аутентификации — **401** от `auth:sanctum`. Порядок в цепочке важен:
  `['auth:sanctum', 'role:admin']`.
- Модели приложения `App\Models\Role` / `App\Models\Permission` наследуют модели
  пакета и добавляют `SoftDeletes` (требование проекта); подключены через
  `config/permission.php` → `models.role` / `models.permission`.
- Права (`permissions`) в текущем наборе не используются — роли достаточно.
  Granular-права добавляются тем же сидером/через `Permission::findOrCreate()`.
- Роуты на группы по ролям **пока не разделены**: защита проставляется точечно
  middleware'ом там, где это требуется бизнес-логикой (сейчас — назначение роли).

## 📝 Правила для агентов
- Все команды — внутри контейнера: `docker compose -f infra/docker-compose.yml exec core ...` или `.\dev.ps1 ...`.
- Не использовать `make` — среда Windows.
- Не создавать вложенные `.git` в подкаталогах.
- Перед коммитом: `git ls-files | findstr /i ".env"` — только `*.example`.
- Секреты не логировать, не коммитить, не отдавать во фронтенд.
- Миграции не править после мержа в `main` — только новая миграция.
- Любое изменение публичного API сопровождается обновлением `contracts/openapi.yaml`.
- **Soft delete обязателен**: каждая таблица содержит `$table->softDeletes()` (`deleted_at`), а соответствующая модель использует трейт `SoftDeletes`. Физическое удаление (`forceDelete`) — только по явному требованию бизнес-логики, не по умолчанию. Исключение — системные таблицы Sanctum/кэша/очередей (`personal_access_tokens`, `cache`, `jobs`) и pivot-таблицы без собственной сущности (`model_has_roles`, `model_has_permissions`, `role_has_permissions`): они чистятся физически (в т.ч. каскадно).
