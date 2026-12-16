# Changelog

Все заметные изменения контракта API. Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/),
версионирование — [SemVer](https://semver.org/lang/ru/).

## [Unreleased]

## [0.8.0] — 2026-12-16

### Добавлено
- `PUT /api/v1/users/{user}/block` — блокировка и разблокировка учётной записи админом (`{blocked: boolean}`), роль `admin` (`200` / `401` / `403` / `404` / `422`).
- Поле `User.blocked` (boolean) в ответах API.
- Схема `UserBlockRequest`.
- Коды журнала аудита `user.blocked` и `user.unblocked`.

### Изменено
- Блокировка отзывает все токены Sanctum пользователя; вход с верным паролем для заблокированной учётной записи даёт `403` у `POST /api/v1/auth/token`.
- Заблокировать собственную учётную запись нельзя — `422` с ошибкой поля `blocked`.

## [0.7.0] — 2026-12-11

### Добавлено
- Локализация сообщений API: заголовок запроса `Accept-Language` (BCP-47, `en` и `ru`), выбор языка по основному подтегу (`ru-RU` → `ru`), неизвестный язык — английский.
- Заголовок ответа `Vary: Accept-Language` для ответов, зависящих от языка.

### Изменено
- `message` и `errors.*` в ответах об ошибках отдаются на языке запроса; без заголовка язык приложения — английский.
- `401` и `403` сохраняют тело `{message}`, текст переведён.

## [0.6.0] — 2026-12-08

### Добавлено
- Тег `audit` и `GET /api/v1/audit-logs` — журнал действий пользователей, только чтение, требует роль `admin` (`200` / `401` / `403` / `422`).
- Фильтры журнала: `causer_id`, `subject` (`user` | `role`) + `subject_id`, `action`, `from` / `to`, `per_page`.
- Схемы `AuditLog`, `AuditLogListResponse`.
- Заголовок ответа `X-Request-Id` (идентификатор запроса, совпадает с полем `request_id` в журнале).

### Действия журнала (`AuditLog.action`)
- `user.created`, `user.updated`, `user.deleted`, `user.role.assigned`, `user.authenticated`, `user.logout`.
- `role.created`, `role.updated`, `role.deleted`.

### Примечание
- Значения полей в журнал не пишутся: для обновления — только имена изменённых атрибутов в `properties.fields`. Пароли и токены в журнал не попадают.


## [0.5.0] — 2026-12-02

### Изменено
- **Ломающее**: у пользователя ровно одна роль. Поле `User.roles` (массив) заменено на `User.role` (строка), поле обязательно.
- **Ломающее**: `PUT /api/v1/users/{user}/roles` заменён на `PUT /api/v1/users/{user}/role`; тело — `{role: string}`, новая роль заменяет текущую.
- **Ломающее**: `POST /api/v1/users` требует `role`; без роли — `422`.
- `DELETE /api/v1/roles/{role}` отдаёт `409`, если роль назначена пользователям (иначе пользователь остался бы без роли).

### Добавлено
- Схема `AssignRoleRequest` вместо `AssignRolesRequest`.

### Удалено
- Схема `AssignRolesRequest`, поле `User.roles`.

## [0.4.0]

### Добавлено
- `GET /api/v1/users` — список пользователей с пагинацией и поиском по `search` (имя/email), `200`.
- `POST /api/v1/users` — создание пользователя, `201`.
- `GET /api/v1/users/{user}` — один пользователь, `200` / `404`.
- `PUT /api/v1/users/{user}` — обновление пользователя (пароль опционален), `200` / `404` / `422`.
- `DELETE /api/v1/users/{user}` — мягкое удаление (soft delete), `204` / `404`.
- `GET|POST /api/v1/roles`, `GET|PUT|DELETE /api/v1/roles/{role}` — CRUD ролей RBAC.
- `PUT /api/v1/users/{user}/roles` — назначение набора ролей (до 0.5.0).
- Схемы `UserCreateRequest`, `UserUpdateRequest`, `UserListResponse`, `RoleRequest`, `AssignRolesRequest`; параметры `UserId`, `RoleId`.
- Теги `users`, `roles` в контракте.

### Изменено
- Soft delete для пользователей: `users.deleted_at`, трейт `SoftDeletes` в модели. Удалённые пользователи не попадают в API и дают `404`.

### Инструментарий
- Экспорт OpenAPI из Laravel (Scramble) в `contracts/generated/openapi.json`.
- CI-проверка расхождений: снимок против кода и покрытие эндпоинтов контрактом.
- Команда `.\dev.ps1 openapi` для перегенерации снимка.

## [0.2.0] — 2026-11-16

### Добавлено
- `POST /api/v1/auth/token` — выдача Bearer-токена Sanctum, `201`; лимит 6 попыток в минуту.
- `DELETE /api/v1/auth/token` — отзыв текущего токена, `204`.
- `GET /api/v1/me` — текущий пользователь в обёртке `data`.
- Схемы `TokenRequest`, `TokenResponse`, `ValidationError`, `UserEnvelope`.
- CORS для origin фронтенда через `FRONTEND_URL`.

### Изменено
- Все прикладные маршруты перенесены под `/api/v1`.
- Неверные учётные данные — `422` с ошибкой поля `email`, а не `401`.

### Удалено
- `GET /api/user` — заменён на `GET /api/v1/me`.

## [0.1.0] — 2026-11-16

### Добавлено
- OpenAPI 3.1 спецификация текущего API: `GET /up`, `GET /api/user`.
- Схемы `User` и `Error`.
- Security scheme `sanctum` (Bearer-токен, без cookie-сессий).
- Правила линта `.spectral.yaml` и CI-проверка `contracts/**`.
