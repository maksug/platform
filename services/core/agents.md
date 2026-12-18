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
- **События**: Kafka 4 (KRaft) — best-effort публикация журнала в топик `audit-events`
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
│   ├── Audit/
│   │   └── ListAuditLogsAction.php  # чтение журнала с фильтрами
│   ├── Auth/
│   │   ├── LoginAction.php    # вызывает TokenService->issue()
│   │   └── LogoutAction.php   # вызывает TokenService->revoke()
│   ├── Menu/             # GetMenuAction, CRUD пунктов меню
│   ├── Roles/            # CRUD ролей + права роли (List/Get/UpdateRolePermissionsAction)
│   └── Users/            # CRUD пользователей + AssignRoleAction, SetUserBlockAction
├── Data/                 # DTO
│   ├── AuditContextData.php   # контекст запроса для журнала
│   ├── IssuedTokenData.php
│   └── MenuNodeData.php       # узел дерева меню для ответа
├── Exceptions/           # доменные исключения
│   ├── InvalidCredentialsException.php
│   ├── MenuItemCycleException.php        # цикл в дереве меню -> 422
│   ├── MenuItemHasChildrenException.php  # удаление пункта с детьми -> 409
│   ├── RoleInUseException.php        # удаление назначенной роли -> 409
│   ├── SelfBlockException.php        # самоблокировка админа -> 422
│   ├── UserBlockedException.php      # вход заблокированного -> 403
│   └── UserRoleRequiredException.php # пустая роль -> 422
├── Http/
│   ├── Controllers/
│   │   └── Api/V1/
│   │       ├── AuditLogController.php   # GET /api/v1/audit-logs
│   │       ├── AuthTokenController.php  # POST/DELETE /api/v1/auth/token
│   │       ├── MeController.php         # GET /api/v1/me
│   │       ├── MenuController.php       # GET /api/v1/menu (публичный)
│   │       ├── MenuItemController.php   # /api/v1/menu-items
│   │       ├── PermissionController.php # GET /api/v1/permissions
│   │       ├── UserController.php       # /api/v1/users, PUT /users/{user}/role|block
│   │       └── RoleController.php       # /api/v1/roles, /roles/{role}/permissions
│   ├── Middleware/
│   │   └── RequestId.php                # X-Request-Id + request_id в attributes
│   ├── Requests/
│   │   ├── Audit/
│   │   │   └── IndexAuditLogsRequest.php
│   │   ├── Auth/
│   │   │   └── IssueTokenRequest.php
│   │   ├── Menu/                        # Store/UpdateMenuItemRequest
│   │   ├── Roles/                       # + UpdateRolePermissionsRequest
│   │   └── Users/                       # Store/Update/Index/AssignRole/SetUserBlock
│   └── Resources/
│       ├── AuditLogResource.php
│       ├── MenuItemResource.php
│       ├── MenuNodeResource.php
│       ├── PermissionResource.php
│       ├── RoleResource.php
│       └── UserResource.php             # `role` (одна роль), `permissions`, `blocked`
├── Models/
│   ├── AuditLog.php         # immut-журнал: без timestamps и SoftDeletes
│   ├── MenuItem.php         # дерево меню: parent_id, SoftDeletes
│   ├── User.php             # + HasRoles (spatie), blocked_at и isBlocked()
│   ├── Role.php             # extends пакета + SoftDeletes
│   └── Permission.php       # extends пакета + SoftDeletes
├── Providers/
├── Services/             # бизнес-правила
│   ├── Audit/
│   │   └── AuditLogger.php     # единственная точка записи журнала
│   ├── Auth/
│   │   └── TokenService.php   # issue(), revoke(), revokeAll()
│   ├── Menu/
│   │   ├── MenuService.php      # treeFor(): дерево с фильтром по правам
│   │   └── MenuItemService.php  # assertNoCycle(): защита дерева от циклов
│   ├── Roles/
│   │   └── RolePermissionService.php # sync() прав роли + сброс кэша spatie
│   └── Users/
│       ├── UserService.php      # create() с обязательной ролью, update(), delete(), setBlocked()
│       └── UserRoleService.php  # assign(): одна роль, замена текущей
└── Support/
    ├── Actions/
    │   └── Action.php         # базовый класс
    ├── Audit/
    │   └── AuditAction.php    # enum кодов действий журнала
    └── Auth/
        └── Permission.php     # enum каталога прав (источник истины)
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
- `KAFKA_*` (`config/kafka.php`) — публикация событий аудита; брокер необязателен, его недоступность не ломает запрос.
- `.env` **не** передаётся через `env_file` в compose — Laravel читает файл сам.
- Тесты идут на PostgreSQL, а не sqlite: нужна pg-специфика (citext, jsonb, регистр).

## 🌐 Локализация (Accept-Language)

- Язык ответа выбирает middleware `App\Http\Middleware\SetLocale` (группа `api`,
  после `RequestId`): `Accept-Language` (`ru-RU,ru;q=0.9,en`), сравнение по
  основному подтегу, поддерживаются `en` и `ru` (`SetLocale::SUPPORTED`).
- Нет заголовка или язык не поддерживается → `config('app.locale')`
  (`APP_LOCALE`, по умолчанию `en`); `fallback_locale` — `en`.
- Тексты: `lang/en/api.php` и `lang/ru/api.php` (доменные ошибки и 401/403),
  `lang/ru/validation.php` (сообщения валидатора; ключей нет — берётся
  английский из фреймворка).
- Доменные исключения несут **ключ** перевода (`MESSAGE_KEY` /
  `translationKey()`), а не готовый текст; HTTP-рендер в `bootstrap/app.php`
  переводит его через `__()`. Новое исключение = ключ в обоих `api.php`
  + `MESSAGE_KEY` + рендер.
- Сообщения FormRequest (`messages()`) — тоже ключи `__()`, не строки.
- Новый язык = каталог `lang/{locale}/` + локаль в `SetLocale::SUPPORTED`.
- Ответы, зависящие от языка, получают `Vary: Accept-Language`.
- Контент в БД не переводится (отдельная задача: jsonb-колонки или
  таблица переводов). Роли и статусы отдаются кодами (`admin`, `user`) —
  подписи на клиенте.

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
| `AuditLog` падает с `column "updated_at" does not exist` | У журнала нет `timestamps()`: модель объявляет `public $timestamps = false` |
| Порядок ключей в `properties` (jsonb) не сохраняется | В тестах сравнивать `toEqual`, а не `toBe` |
| Суффикс «(and N more errors)» в `message` ошибки валидации остаётся английским | Его формирует фреймворк, ключа перевода нет; итоговое сообщение собирается из первой ошибки валидации — она переводится |

## 🗺 Маршруты и эндпоинты
| Метод | URI | Статус |
|---|---|---|
| GET | `/up` | health-check Laravel (200) |
| GET | `/` | JSON-заглушка `{name, status, api}` (200) |
| POST | `/api/v1/auth/token` | выдача Bearer-токена, `throttle:6,1` (201 / 403 / 422 / 429) |
| DELETE | `/api/v1/auth/token` | отзыв текущего токена, `auth:sanctum` (204 / 401) |
| GET | `/api/v1/me` | текущий пользователь, `auth:sanctum` (200 / 401) |
| GET | `/api/v1/users` | список пользователей, `permission:users.view`, поиск `search`, пагинация (200 / 401 / 403) |
| POST | `/api/v1/users` | создание пользователя, `permission:users.create`, `role` обязательна (201 / 401 / 403 / 422) |
| GET | `/api/v1/users/{user}` | один пользователь, `permission:users.view` (200 / 401 / 403 / 404) |
| PUT | `/api/v1/users/{user}` | обновление данных, `permission:users.update`, без роли (200 / 401 / 403 / 404 / 422) |
| DELETE | `/api/v1/users/{user}` | мягкое удаление, `permission:users.delete` (204 / 401 / 403 / 404) |
| PUT | `/api/v1/users/{user}/role` | замена единственной роли, `permission:roles.manage` (200 / 401 / 403 / 404 / 422) |
| PUT | `/api/v1/users/{user}/block` | блокировка/разблокировка `{blocked}`, `permission:users.block` (200 / 401 / 403 / 404 / 422) |
| GET | `/api/v1/roles` | список ролей, `permission:roles.view`, поиск `search`, пагинация (200 / 401 / 403) |
| POST | `/api/v1/roles` | создание роли, `permission:roles.manage` (201 / 401 / 403 / 422) |
| GET | `/api/v1/roles/{role}` | одна роль, `permission:roles.view` (200 / 401 / 403 / 404) |
| PUT | `/api/v1/roles/{role}` | переименование роли, `permission:roles.manage` (200 / 401 / 403 / 404 / 422) |
| DELETE | `/api/v1/roles/{role}` | мягкое удаление, `permission:roles.manage`, `409` если роль назначена (204 / 401 / 403 / 404 / 409) |
| GET | `/api/v1/permissions` | каталог прав, `permission:roles.view` (200 / 401 / 403) |
| GET | `/api/v1/roles/{role}/permissions` | права роли, `permission:roles.view` (200 / 401 / 403 / 404) |
| PUT | `/api/v1/roles/{role}/permissions` | замена прав роли, `permission:roles.manage`, аудит `role.permissions.updated` (200 / 401 / 403 / 404 / 422) |
| GET | `/api/v1/menu` | дерево меню, публичный (Bearer опционален), фильтр по правам (200) |
| GET | `/api/v1/menu-items` | список пунктов меню, `permission:menu.manage` (200 / 401 / 403) |
| POST | `/api/v1/menu-items` | создание пункта, `permission:menu.manage` (201 / 401 / 403 / 422) |
| PUT | `/api/v1/menu-items/{menuItem}` | обновление пункта, `permission:menu.manage`, `422` при цикле (200 / 401 / 403 / 404 / 422) |
| DELETE | `/api/v1/menu-items/{menuItem}` | мягкое удаление, `permission:menu.manage`, `409` если есть дети (204 / 401 / 403 / 404 / 409) |
| GET | `/api/v1/help` | каталог опубликованных статей помощи, поиск `search`, `auth:sanctum` (200 / 401) |
| GET | `/api/v1/help/context/{context}` | контекстная подсказка по ключу элемента, `auth:sanctum` (200 / 401 / 404) |
| GET | `/api/v1/help/{slug}` | одна опубликованная статья с Markdown, `auth:sanctum` (200 / 401 / 404) |
| GET | `/api/v1/help-articles` | список статей для редактора (включая черновики), `permission:help.manage` (200 / 401 / 403) |
| POST | `/api/v1/help-articles` | создание статьи, `permission:help.manage` (201 / 401 / 403 / 422) |
| GET | `/api/v1/help-articles/{helpArticle}` | одна статья для редактора (включая черновик), `permission:help.manage` (200 / 401 / 403 / 404) |
| PUT | `/api/v1/help-articles/{helpArticle}` | обновление статьи, `permission:help.manage` (200 / 401 / 403 / 404 / 422) |
| DELETE | `/api/v1/help-articles/{helpArticle}` | мягкое удаление статьи, `permission:help.manage` (204 / 401 / 403 / 404) |
| GET | `/api/v1/audit-logs` | журнал действий, `permission:audit.view`, фильтры + пагинация (200 / 401 / 403 / 422) |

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
- **Каталог прав — enum `App\Support\Auth\Permission`** (`users.view`,
  `users.create`, `users.update`, `users.delete`, `users.block`, `roles.view`,
  `roles.manage`, `audit.view`, `menu.manage`, `help.manage`). Enum — источник истины: валидация
  запросов и контракт опираются на `Permission::values()`, а записи в таблице
  `permissions` накатывает `PermissionSeeder` (вызывается из `RoleSeeder`).
- **Права роли — данные, а не код**: меняются через
  `PUT /api/v1/roles/{role}/permissions` (`RolePermissionService::sync()`).
  После `syncPermissions` обязательно сбрасывается кэш spatie
  (`PermissionRegistrar::forgetCachedPermissions()`), иначе следующий запрос
  отработает по устаревшему набору прав.
- Маршруты закрыты правами `permission:*`, а не `role:admin`. Пользователь без
  права получает **403**; отсутствие токена — **401**.
- `UserResource` отдаёт `permissions` (имена прав роли, отсортированы) — клиент
  скрывает недоступные разделы по данным, а не по имени роли.

## 🧭 Меню (menu_items)

- Одно меню на систему: таблица `menu_items`, дерево через `parent_id`
  (`null` — корень), без отдельной таблицы `menus`. Поля: `label`, `icon`,
  `route_name` или `url` (взаимно исключаются), `sort_order`, `permission`
  (право из каталога или `null` — доступен любому вошедшему), `requires_auth`
  (`false` — пункт виден анониму).
- `GET /api/v1/menu` — **публичный** маршрут (без `auth:sanctum`): пользователь
  резолвится опционально (`$request->user('sanctum')`). `MenuService::treeFor()`
  строит дерево и фильтрует по правам: гость видит только `requires_auth = false`;
  вошедший — пункты без права и пункты по своим правам. Ветка скрывается целиком,
  если родитель недоступен; пустая группа без ссылки и детей скрывается.
- CRUD `/api/v1/menu-items` под `menu.manage`: `MenuItemService::assertNoCycle()`
  запрещает делать родителем потомка (`MenuItemCycleException` → 422, поле
  `parent_id`); удаление пункта с детьми — `MenuItemHasChildrenException` → 409.
  Пункты удаляются мягко (`SoftDeletes`).
- Иконки хранятся строками `mdi:*`; whitelist иконок живёт на клиенте
  (`frontend/admin/src/icons.ts`), неизвестная иконка не ломает навигацию.
- Действия пишутся в аудит: `menu_item.created` / `menu_item.updated` /
  `menu_item.deleted`.

## ❓ Помощь (help_articles)

- Таблица `help_articles`: `slug` (уникален среди неудалённых), `title`,
  `content` (Markdown), `context_key` (привязка к элементу UI, уникален среди
  неудалённых, `null` — только каталог), `sort_order`, `is_published`,
  `softDeletes`. Уникальность — частичные индексы `where deleted_at is null`.
- Чтение (`auth:sanctum`, без права): `GET /api/v1/help` (опубликованные без
  тела, поиск `search`), `GET /api/v1/help/context/{context}` (подсказка по
  ключу), `GET /api/v1/help/{slug}` (статья с телом). Черновики дают `404`.
- Редактор (`permission:help.manage`): `GET/POST /api/v1/help-articles`,
  `GET/PUT/DELETE /api/v1/help-articles/{helpArticle}`; CRUD пишется в аудит
  (`help_article.created/updated/deleted`).
- `HelpArticleSeeder` — стартовые статьи (идемпотентно по `slug`).
- Фронт: `MarkdownView` (marked + DOMPurify), `HelpPage` (`/help`, `/help/:slug`),
  `HelpHint` (подсказка по `context_key`), `HelpEditPage` (`/help-edit`).

## 🚫 Блокировка пользователя

- Состояние хранится в `users.blocked_at` (миграция `add_blocked_at_to_users_table`):
  `NULL` — активен, заполнено — заблокирован. Отдельного булева флага нет, чтобы
  состояние и момент блокировки не разъезжались; в API отдаётся `User.blocked`.
- Меняет только админ: `PUT /api/v1/users/{user}/block` с телом `{blocked: boolean}`,
  маршрут закрыт middleware `role:admin` (403 для не-админа).
- Сценарий — `SetUserBlockAction`: `UserService::setBlocked()` пишет/очищает
  `blocked_at`, при блокировке `TokenService::revokeAll()` отзывает все токены
  Sanctum (активные сессии завершаются). Разблокировка токены не возвращает —
  нужен повторный вход.
- Заблокировать собственную учётную запись нельзя (`SelfBlockException` → 422,
  поле `blocked`). Вход заблокированного с верным паролем даёт `UserBlockedException`
  → 403 у `POST /api/v1/auth/token` (проверка после пароля, чтобы не раскрывать
  существование учётной записи).
- Действия пишутся в аудит: `user.blocked` / `user.unblocked` с `{from, to}`.

## 🧾 Аудит действий (audit_logs)

- Таблица `audit_logs` — **неизменяемый журнал**: записи не редактируются и не
  удаляются. Это **исключение из правила soft delete**: нет `deleted_at`, нет
  `timestamps()`, модель `AuditLog` объявляет `public $timestamps = false`.
  Время события — `occurred_at`.
- **Единственная точка записи — `App\Services\Audit\AuditLogger::log()`**.
  Контроллеры и модели журнал не пишут. Новый сценарий (Action), который меняет
  данные или сессию, обязан вызвать логгер:
  `app(AuditLogger::class)->log(AuditAction::UserCreated, $user, ['role' => $role])`.
- Коды действий — enum `App\Support\Audit\AuditAction` (`user.created`,
  `user.updated`, `user.deleted`, `user.role.assigned`, `user.blocked`,
  `user.unblocked`, `user.authenticated`, `user.logout`, `role.created`,
  `role.updated`, `role.deleted`, `role.permissions.updated`,
  `menu_item.created`, `menu_item.updated`, `menu_item.deleted`,
  `help_article.created`, `help_article.updated`, `help_article.deleted`). Новый код
  добавляется в enum, в фильтр `action` контракта и в тесты.
- `properties` — **белый список** (`from`, `to`, `fields`, `name`, `role`,
  `device_name`); пароли, токены и произвольные поля туда не попадают.
  `from`/`to` могут быть плоскими списками строк (например, `role.permissions.updated`).
- Контекст запроса (исполнитель, роль, маршрут, IP, user-agent, `X-Request-Id`,
  статус) собирается в `AuditContextData` из request-скоупа — Action про HTTP
  не знает. В консоли и очередях контекст пустой, запись всё равно создаётся.
- После записи в БД событие best-effort уходит в Kafka-топик `audit-events`
  (`config/kafka.php` → `KAFKA_TOPIC_AUDIT_EVENTS`); недоступность брокера
  **не** ломает запрос.
- Чтение — `GET /api/v1/audit-logs`, `permission:audit.view`; фильтры
  `causer_id`, `subject` + `subject_id`, `action`, `from`/`to`, пагинация.
  Наружу отдаётся алиас субъекта (`user`, `role`, `menu_item`, `help_article`), а не FQCN модели.

## 📝 Правила для агентов
- Все команды — внутри контейнера: `docker compose -f infra/docker-compose.yml exec core ...` или `.\dev.ps1 ...`.
- Не использовать `make` — среда Windows.
- Не создавать вложенные `.git` в подкаталогах.
- Перед коммитом: `git ls-files | findstr /i ".env"` — только `*.example`.
- Секреты не логировать, не коммитить, не отдавать во фронтенд.
- Миграции не править после мержа в `main` — только новая миграция.
- Любое изменение публичного API сопровождается обновлением `contracts/openapi.yaml`.
- **Soft delete обязателен**: каждая таблица содержит `$table->softDeletes()` (`deleted_at`), а соответствующая модель использует трейт `SoftDeletes`. Физическое удаление (`forceDelete`) — только по явному требованию бизнес-логики, не по умолчанию. Исключения — системные таблицы Sanctum/кэша/очередей (`personal_access_tokens`, `cache`, `jobs`), pivot-таблицы без собственной сущности (`model_has_roles`, `model_has_permissions`, `role_has_permissions`) и неизменяемый журнал `audit_logs`: они чистятся физически (в т.ч. каскадно) либо не удаляются вовсе.
- **Новый Action, меняющий данные или сессию, вызывает `AuditLogger`** — см. раздел «Аудит действий».
