# Admin — административная панель

Vue 3 + TypeScript + Vuetify 4 + Vite, запускается в Docker-контейнере.

## Запуск

```powershell
# Поднять dev-сервер (профиль frontend: portfolio + admin)
.\dev.ps1 frontend

# Логи
.\dev.ps1 logs admin

# Остановить
.\dev.ps1 down
```

## Команды

```powershell
# type-check + build
.\dev.ps1 npm admin run build

# type-check только
.\dev.ps1 npm admin run type-check

# Генерация типов из контракта
.\dev.ps1 npm admin run generate:api

# Пересобрать список всех иконок MDI для пикера (после обновления @mdi/js)
.\dev.ps1 npm admin run generate:icons
```

## Структура

| Файл | Назначение |
|---|---|
| `src/App.vue` | корневой компонент (`<router-view />`) |
| `src/main.ts` | точка входа (pinia, router, vuetify, моки) |
| `src/api/http.ts` | HTTP-клиент: Bearer-токен, разбор ошибок по контракту |
| `src/api/schema.d.ts` | типы из `contracts/openapi.yaml` (генерируются) |
| `src/api/auth.ts` | issueToken / revokeToken / fetchMe |
| `src/api/users.ts` | fetchUsers (пока моки; эндпоинт в разработке) |
| `src/api/permissions.ts` | каталог прав, права роли, сохранение матрицы |
| `src/api/menu.ts` | дерево меню и CRUD пунктов меню |
| `src/api/help.ts` | каталог/статьи помощи, контекстные подсказки, CRUD редактора |
| `src/api/types.ts` | алиасы типов из контракта |
| `src/mocks/handlers.ts` | MSW-моки (по формату контракта) |
| `src/mocks/browser.ts` | регистрация сервисного воркера |
| `src/stores/auth.ts` | pinia-стор сессии (токен, профиль) |
| `src/router/index.ts` | маршруты + guard авторизации |
| `src/plugins/vuetify.ts` | тема, шрифтовые иконки MDI (`@mdi/font`), locale, дефолты |
| `src/icons.ts` | иконки MDI как CSS-классы, `resolveMenuIcon` |
| `src/menuIconNames.ts` | список всех имён иконок MDI (генерируется `generate:icons`) |
| `src/layouts/AdminLayout.vue` | v-app + AppBar + NavDrawer |
| `src/components/layout/AdminNav.vue` | навигация из `GET /api/v1/menu` (дерево) |
| `src/components/layout/NavTree.vue` | рекурсивный рендер узлов меню |
| `src/pages/LoginPage.vue` | форма входа (email/password, ошибки 422) |
| `src/pages/DashboardPage.vue` | сводка: профиль + пользователи |
| `src/pages/UsersPage.vue` | таблица пользователей с поиском |
| `src/pages/RolesPage.vue` | CRUD ролей |
| `src/pages/PermissionsPage.vue` | матрица роль × право |
| `src/pages/MenuPage.vue` | редактор пунктов меню (дерево, фильтр по роли + предпросмотр) |
| `src/components/menu/MenuPreviewTree.vue` | дерево меню для предпросмотра под роль |
| `src/components/icons/IconPicker.vue` | выбор иконки из всех MDI (модальное окно) |
| `src/pages/HelpPage.vue` | каталог помощи (`/help`) и статья (`/help/:slug`) |
| `src/pages/HelpEditPage.vue` | редактор статей (`/help-edit`, право `help.manage`) |
| `src/components/help/MarkdownView.vue` | рендер Markdown (marked + DOMPurify) |
| `src/components/help/HelpHint.vue` | контекстная подсказка по `context_key` |
| `src/pages/ForbiddenPage.vue` | 403 (нет права на раздел) |
| `src/pages/NotFoundPage.vue` | 404 (v-empty-state) |
| `vite.config.ts` | Vite (host 0.0.0.0, polling для bind-mount Windows) |
| `Dockerfile` | образ `node:22-alpine`, tini, npm ci |
| `compose.yml` | сервис `admin`, профиль `frontend` |

## Правила

- TypeScript strict, type-check через `vue-tsc --build` (project references).
- `.env` не коммитится; шаблон — `.env.example`.
- `node_modules` и `dist` живут в именованных томах, не в bind-mount.
- Типы API — только из `contracts/openapi.yaml` (`npm run generate:api`); вручную не дублируем.
- MSW-моки (VITE_MOCK=true) по формату контракта: коды ответов, поля ошибок.
- Порт: `${ADMIN_PORT:-5174}` (хост) → `5173` (контейнер).
- Исходники на хосте доступны через bind-mount; изменения сразу видны.

## Аутентификация

Работает на реальном API `services/core` (Sanctum, Bearer-токен), без моков:

| Действие | Запрос |
|---|---|
| Вход | `POST /api/v1/auth/token` → 201 `{token, token_type, user}` |
| Текущий пользователь | `GET /api/v1/me` → 200 `{data: User}` |
| Выход | `DELETE /api/v1/auth/token` → 204 |
| Истёкший/отозванный токен | 401 → сессия рвётся, редирект на `/login` |

Dev-аккаунт для локального входа (создаётся вручную, в БД):

```
admin@example.com / password
```

Создать или пересоздать:

```powershell
docker compose -f infra/docker-compose.yml exec core php artisan tinker --execute="App\Models\User::updateOrCreate(['email'=>'admin@example.com'],['name'=>'Site Administrator','password'=>bcrypt('password')]);"
```

> `email_verified_at` у модели не в `#[Fillable]`, поэтому поле остаётся `null`,
> пока его не выставят явно (`->forceFill([...])->save()`).

CORS: API разрешает только origin из `FRONTEND_URL`. Для локальной разработки:

```
FRONTEND_URL=http://localhost:5173,http://localhost:5174
```

(`5173` — portfolio, `5174` — admin).

## Моки

`VITE_MOCK=false` по умолчанию — админка идёт на live API. Код MSW-моков
остаётся в `src/mocks/` для точечной разработки ещё не готовых эндпоинтов:
включить — `VITE_MOCK=true` в `.env` и перезапустить dev-сервер.

`GET /api/v1/users` в API отсутствует (404), поэтому раздел «Пользователи»
показывает состояние «раздел в разработке» — данные моками не подменяются.
