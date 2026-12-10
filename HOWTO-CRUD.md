# Как добавить CRUD-эндпоинт: подробная инструкция

> Документ для тех, кто впервые работает в этом репозитории.
> Здесь описано **всё** от идеи до зелёного CI: миграция → модель → фабрика → сидер →
> сервис → Action → валидация → ресурс → контроллер → маршрут → тесты → контракт → фронтенд.
>
> Каждый шаг сопровождается объяснением **«зачем это нужно»**, а не только **«что написать»**.
> Пример — вымышленная сущность `Category` (категории), чтобы не смешивать с реальным кодом.
> Реальные аналоги в проекте: `app/Actions/Users/*`, `app/Actions/Roles/*`.

---

## Оглавление

- [0. Что нужно знать до начала](#0-что-нужно-знать-до-начала)
- [1. Карта проекта: какой файл за что отвечает](#1-карта-проекта-какой-файл-за-что-отвечает)
- [2. Порядок работы (почему контракт идёт параллельно с кодом)](#2-порядок-работы)
- [3. Шаг 0 — проектирование: что именно мы создаём](#3-шаг-0--проектирование)
- [4. Шаг 1 — миграция](#4-шаг-1--миграция)
- [5. Шаг 2 — модель](#5-шаг-2--модель)
- [6. Шаг 3 — фабрика (тестовые данные)](#6-шаг-3--фабрика)
- [7. Шаг 4 — сидер (демо-данные)](#7-шаг-4--сидер)
- [8. Шаг 5 — сервис (бизнес-правила)](#8-шаг-5--сервис)
- [9. Шаг 6 — Action (сценарий)](#9-шаг-6--action-сценарий)
- [10. Шаг 7 — FormRequest (валидация)](#10-шаг-7--formrequest-валидация)
- [11. Шаг 8 — Resource (формат ответа)](#11-шаг-8--resource-формат-ответа)
- [12. Шаг 9 — контроллер](#12-шаг-9--контроллер)
- [13. Шаг 10 — маршруты и доступ](#13-шаг-10--маршруты-и-доступ)
- [14. Шаг 11 — доменные исключения](#14-шаг-11--доменные-исключения)
- [15. Шаг 12 — тесты](#15-шаг-12--тесты)
- [16. Шаг 13 — контракт (openapi.yaml + CHANGELOG + снимок)](#16-шаг-13--контракт)
- [17. Шаг 14 — фронтенд (типы, api-слой, моки, страница)](#17-шаг-14--фронтенд)
- [18. Шаг 15 — финальная проверка перед коммитом](#18-шаг-15--финальная-проверка)
- [19. Чек-лист CRUD](#19-чек-лист-crud)
- [20. Частые ошибки и ловушки проекта](#20-частые-ошибки-и-ловушки)
- [21. Глоссарий](#21-глоссарий)
- [22. Шаблон-заготовка (копировать отсюда)](#22-шаблон-заготовка-копировать-отсюда)

---

## 0. Что нужно знать до начала

### 0.1. Ничего не запускаем руками

Вся разработка живёт в Docker. На хосте стоит **нативный PostgreSQL на порту 5432** —
его трогать нельзя, контейнерная база живёт на **5433**.

Команды проекта — через обёртку в корне (`dev.ps1`). Она знает, где лежит
`infra/docker-compose.yml`, и выполняет команды **внутри контейнера `core`**:

```powershell
.\dev.ps1 up                # поднять платформу
.\dev.ps1 frontend          # фронтенд (admin/portfolio)
.\dev.ps1 test              # Pest
.\dev.ps1 pint              # форматирование кода
.\dev.ps1 stan              # Larastan (статический анализ)
.\dev.ps1 qa                # pint --test + stan + test одной командой
.\dev.ps1 artisan migrate   # любая команда artisan
.\dev.ps1 sh                # shell внутри контейнера core
```

`make` не использовать — среда Windows, все обёртки в `dev.ps1`.

### 0.2. Два файла `.env` — не путать

| Файл | Для чего |
|---|---|
| `infra/.env` | настройки `docker compose`: порты, `POSTGRES_*` |
| `services/core/.env` | настройки Laravel: `DB_*`, `REDIS_*`, `FRONTEND_URL` |

Они должны совпадать по части базы. Проверка: `.\dev.ps1 env-check`.

### 0.3. Правила уровней

- Корневой `agents.md` — структура монорепо, Docker, git.
- `services/core/agents.md` — стек, слои, тесты, ловушки Laravel.
- `frontend/agents.md` — контракт, моки, запрет на секреты бэкенда.

⚠️ Некоторые инструменты читают **только корневой** `agents.md`. Работая в
`services/core/`, открывайте `services/core/agents.md` явно.

---

## 1. Карта проекта: какой файл за что отвечает

Запрос проходит через слои сверху вниз. Каждый слой умеет делать **только своё**:

```
HTTP-запрос
   ↓
routes/api.php            список URL, к какому контроллеру и с какими middleware
   ↓
Http/Controllers          ТОЛЬКО: принять запрос → отдать в Action → обернуть ответ в Resource
   ↓  (тип Request — валидация до входа в контроллер)
Http/Requests             правила валидации, права на действие (authorize)
   ↓
Actions                   сценарий: что и в каком порядке происходит
   ↓
Services                  бизнес-правила: инварианты, транзакции, исключения
   ↓
Models                    данные: таблица, связи, касты, scope'ы
   ↓
Http/Resources            сериализация ответа: какие поля видит клиент
```

Раскладка внутри сервиса:

```
services/core/
├── app/
│   ├── Actions/Users/          # CreateUserAction, ListUsersAction, ...
│   ├── Data/                   # DTO (если результат сложнее одной модели)
│   ├── Exceptions/             # доменные исключения
│   ├── Http/
│   │   ├── Controllers/Api/V1/ # контроллеры версии v1
│   │   ├── Requests/Users/     # FormRequest'ы
│   │   └── Resources/          # UserResource, RoleResource
│   ├── Models/                 # User, Role, Permission, AuditLog
│   ├── Services/Users/         # UserService, UserRoleService
│   ├── Services/Audit/         # AuditLogger — запись журнала действий
│   ├── Support/Audit/          # AuditAction — коды действий
│   └── Support/Actions/Action.php  # базовый класс-маркер для Action
├── database/
│   ├── migrations/             # схема БД, по файлу на изменение
│   ├── factories/              # генератор тестовых данных
│   └── seeders/                # демо/базовые данные
├── routes/api.php              # API-маршруты
├── bootstrap/app.php           # middleware, алиасы, обработка исключений
└── tests/
    ├── Feature/                # HTTP-тесты эндпоинтов
    └── Unit/                   # тесты правил без HTTP
```

### 1.1. Зачем столько файлов на один эндпоинт

Потому что у каждого слоя свой повод измениться:

- Поменялся **формат ответа** — правим только `Resource`, тесты бизнес-логики не падают.
- Поменялись **правила валидации** — только `FormRequest`.
- Появился **второй вход** (CLI-команда, очередь, фронт) — переиспользуется `Action`,
  контроллер не размножается.
- **Бизнес-правило** нужно проверить без HTTP — вызываем `Service` в unit-тесте.

Правило-ориентир: **в контроллере не должно быть `if` сложнее «взять параметр».**
Если в контроллере появляется условие — ему место в Service.

---

## 2. Порядок работы

Проект живёт по контракту (`contracts/README.md`, правило 1):
**схема меняется вместе с кодом в одном PR; расхождение — ошибка.**

Поэтому реальный порядок такой:

1. Спроектировать API (шаг 0) — названия, поля, коды ответов.
2. **Сразу** описать эндпоинт в `contracts/openapi.yaml`.
3. Написать бэкенд: миграция → модель → … → маршруты.
4. Написать тесты.
5. Перегенерировать снимок схемы и проверить расхождение.
6. Обновить фронтенд (типы → api → моки → страница).
7. Прогнать `.\dev.ps1 qa` и type-check фронта.
8. Запись в `contracts/CHANGELOG.md`, версия в `info.version`.

Фронтенд не ждёт «пока бэкенд допилят»: он работает по контракту и MSW-мокам.

---

## 3. Шаг 0 — проектирование

До первой строчки кода ответьте письменно (можно в описании PR):

| Вопрос | Пример ответа для `Category` |
|---|---|
| Как называется сущность во множественном числе? | `categories` |
| Какие поля и типы? | `id:int`, `name:string(255)`, `slug:string(255)`, `description:?text`, `created_at`, `updated_at` |
| Удаление мягкое или нет? | мягкое (`deleted_at`) — история нужна |
| Есть ли уникальность? | `slug` уникален **среди неудалённых** |
| Кто может создавать/удалять? | только роль `admin` |
| Нужен ли список с поиском и пагинацией? | да: `search` по `name|slug`, `per_page` |
| Коды ответов | `200`, `201`, `204`, `401`, `403`, `404`, `409`, `422` |

Эта таблица — будущий контракт. Если ответа нет — спросите у постановщика,
а не придумывайте в коде.

### 3.1. Соглашения имён (соблюдать обязательно)

| Что | Форма | Пример |
|---|---|---|
| Таблица | множественное число, нижний регистр, `_` | `categories` |
| Модель | единственное число, CamelCase | `Category` |
| Внешний ключ | `<related>_id` | `category_id` |
| Индекс | `<таблица>_<колонки>_<тип>_index/unique` | `categories_slug_unique` |
| Класс Action | `<Глагол><Сущность>Action` | `CreateCategoryAction` |
| Класс Request | `<Действие><Сущность>Request` | `StoreCategoryRequest` |
| Ресурс | `<Сущность>Resource` | `CategoryResource` |
| Имя маршрута | `apiResource` даёт `<сущность>.<действие>`; отдельные маршруты именуются `api.v1.<сущность>.<действие>` | `categories.store`, `api.v1.users.role.update` |
| Тест-файл | `<Сущность>EndpointTest.php` | `CategoryEndpointTest.php` |

---

## 4. Шаг 1 — миграция

### 4.1. Что это и почему нельзя менять БД руками

Миграция — файл-инструкция «как изменить схему базы». Все разработчики и серверы
прогоняют один и тот же набор файлов, поэтому их схемы одинаковы. Laravel хранит
в таблице `migrations` список уже применённых файлов и не применяет их повторно.

**Правило проекта:** миграция — единственный способ изменить схему.
`psql`/Adminer «быстро добавить колонку» — прямой путь к рассинхрону и падению тестов.

### 4.2. Создать файл

```powershell
.\dev.ps1 artisan make:migration create_categories_table
```

Файл появится в `database/migrations/` с префиксом времени:
`2026_12_03_101500_create_categories_table.php`. Префикс = порядок применения.
**После коммита в `main` имя и содержимое применённой миграции не меняют** —
на другой машине миграция уже прогнана, правка не применится. Нужное изменение —
новая миграция (`add_...`, `rename_...`, `drop_...`).

### 4.3. Написать `up()` и `down()`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();                                  // bigint PK (bigIncrements)
            $table->string('name');                        // varchar(255) NOT NULL
            $table->string('slug');
            $table->text('description')->nullable();       // NULL разрешён
            $table->timestamps();                          // created_at + updated_at
            $table->softDeletes();                         // deleted_at (для мягкого удаления)

            $table->unique('slug');                        // индекс уникальности
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
```

Разбор построчно:

- `$table->id()` — surrogate-ключ `bigint`. В проекте сущности имеют числовой `id`.
- `->nullable()` — колонка допускает `NULL`. Добавляете nullable-колонку в
  существующую таблицу — это безопасно; `NOT NULL` без значения по умолчанию —
  падение на непустой таблице.
- `timestamps()` — обязателен: `Resource` отдаёт `created_at`/`updated_at`,
  Eloquent их заполняет сам.
- `softDeletes()` — нужен, если запись «удаляем, но оставляем в истории».
  Тогда модель использует трейт `SoftDeletes`, и `SELECT` по умолчанию
  скрытые записи не возвращает.
- `down()` — обратная операция. Если `down()` не написать, `migrate:rollback`
  упадёт. Для правок данных (не схемы) `down()` обязан что-то осмысленное делать
  или явно объяснять в комментарии, почему откат не полного круга.

### 4.4. Уникальность с условием (паттерн проекта)

`slug` должен быть уникален только среди **живых** записей: после мягкого удаления
освободившееся имя можно использовать снова. Простой `unique('slug')` этого не даст.

В PostgreSQL — частичный уникальный индекс:

```php
Schema::table('categories', function (Blueprint $table) {
    $table->unique('slug');
});

// PostgreSQL-специфично: обычный Blueprint условия не поддерживает.
DB::statement('drop index if exists categories_slug_unique');
DB::statement(
    'create unique index categories_slug_live_unique on categories (slug) where deleted_at is null'
);
```

Так устроены индексы в проекте: `roles_name_guard_unique`,
`model_has_roles_single_role_per_user_unique`. Держите имя индекса ≤ 63 символов —
PostgreSQL обрежет длиннее, и `drop index` не найдёт индекс по имени.

### 4.5. Применить

```powershell
.\dev.ps1 migrate                                  # artisan migrate
.\dev.ps1 artisan migrate:fresh --seed             # сброс схемы + миграции + сиды (ОСТОРОЖНО)
.\dev.ps1 seed                                     # только сиды поверх текущей схемы
```

`migrate:fresh` удаляет все таблицы и данные. Обёртки `.\dev.ps1 fresh` и `.\dev.ps1 seed`
аргументы в artisan **не пробрасывают** (см. `dev.ps1`), поэтому флаг `--seed` дают
через `.\dev.ps1 artisan migrate:fresh --seed`.

Если том БД уже инициализирован, а вы поменяли `POSTGRES_DB`/`POSTGRES_USER`
в `infra/.env` — база **не переключится**: в томе старый кластер. Нужен
`.\dev.ps1 clean` (удаляет тома безвозвратно) или ручное `DROP/CREATE DATABASE`.

---

## 5. Шаг 2 — модель

```php
<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Категория. Мягкое удаление — история остаётся, имя освобождается.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 */
#[Fillable(['name', 'slug', 'description'])]
#[Hidden(['deleted_at'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;
    use SoftDeletes;

    /**
     * Явное указание типа фабрики нужно для статического анализа:
     * Category::factory() иначе теряет тип и Larastan ругается на $model->id.
     */
    protected static function newFactory(): CategoryFactory
    {
        return CategoryFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'description' => 'string',
        ];
    }
}
```

Что здесь важно:

- **`#[Fillable([...])]`** — белый список полей для массового заполнения
  (`Model::create($data)`, `$model->update($data)`). Без него `create()` silently
  проигнорирует поля, и вы будете час искать, почему `description` не сохраняется.
  В проектном стиле `fillable` задаётся атрибутом (как в `User`), а не свойством.
- **Никогда не используйте `$guarded = []`** — это дыра: клиент сможет передать
  `is_admin` или `deleted_at` и получить его в модели.
- **`casts()`** — приводит типы: `bool`, `int`, `'datetime'`, `'encrypted'`,
  `'hashed'` (пароль хешируется автоматически — см. `User`).
- **`SoftDeletes`** — обязан быть, если в миграции есть `deleted_at`. Иначе
  `$model->delete()` удалит строку физически.
- **PHPDoc `@property`** — не украшение: без него редактор и Larastan не знают поля,
  и автодополнение молчит.
- **`newFactory()`** — привязывает фабрику, если её имя не выводится из модели.
- **`#[Hidden([...])]`** — поля из этого списка не попадут в JSON при сериализации
  (например `password`, `deleted_at`). Это защита от утечки, если модель передадут
  напрямую — но в проекте принято всегда использовать `Resource`, который формирует
  белый список полей явно.
- Связи объявляйте здесь же, с возвратом типа:

```php
public function products(): HasMany
{
    return $this->hasMany(Product::class);
}
```

---

## 6. Шаг 3 — фабрика

Фабрика создаёт записи **для тестов**. Без неё каждый тест начинает с
`INSERT`-блока на 20 строк, и тесты перестают быть читаемыми.

```php
<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(10),
        ];
    }

    /**
     * Категория без описания — отдельное состояние для тестов краевых случаев.
     */
    public function withoutDescription(): static
    {
        return $this->state(fn (array $attributes) => [
            'description' => null,
        ]);
    }
}
```

Правила:

- `definition()` возвращает **полностью валидный набор полей** — запись проходит
  все `NOT NULL`/уникальности.
- Уникальные колонки через `fake()->unique()` (или `->state()`), иначе тесты падают
  на уникальности при второй записи.
- Состояния (`withoutDescription`, `archived`) называются по смыслу, а не по полю:
  читается как предложение — `Category::factory()->archived()->create()`.
- В тестах: `Category::factory()->count(5)->create()`,
  `Category::factory()->state(['slug' => 'taken'])->create()`.

---

## 7. Шаг 4 — сидер

Сидер наполняет **демо-данные**: локальный запуск, Adminer, фронт без моков.
Тесты на сидерах не пишут — они полагаются на фабрики.

```php
<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Список ниже — источник истины. Идемпотентен: repeated run не создаёт дублей.
     */
    public const CATEGORIES = ['Backend', 'Frontend', 'DevOps'];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            Category::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }
    }
}
```

- **`firstOrCreate` вместо `create`** — сидер запускают несколько раз; `create`
  упадёт на уникальности.
- Константа со списком полезна: тесты и другие сидеры ссылаются на неё, а не на строку.
- Подключите к общему сидеру, если данные нужны после `.\dev.ps1 artisan migrate:fresh --seed`:

```php
// database/seeders/DatabaseSeeder.php
$this->call(CategorySeeder::class);
```

---

## 8. Шаг 5 — сервис

Сервис — единственное место, где живут **правила**, которые должны выполняться
при любом входе (HTTP, консоль, очередь).

```php
<?php

namespace App\Services\Categories;

use App\Models\Category;
use Illuminate\Support\Str;

class CategoryService
{
    /**
     * @param array<string, mixed> $attributes без ключа `slug`
     */
    public function create(array $attributes): Category
    {
        $category = new Category($attributes);
        $category->slug = $this->uniqueSlug($attributes['name']);

        $category->save();

        return $category;
    }

    /**
     * Slug уникален среди живых записей: суффикс -2, -3, ...
     */
    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'category';
        $slug = $base;

        for ($i = 2; Category::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
```

Критерии:

- **Сигнатура метода описывает намерение**, а не запрос: `create(array $attributes)`,
  а не `create(Request $request)`. Сервис не знает про HTTP — иначе его не вызвать
  из команды artisan.
- **Транзакция** — если запись состоит из нескольких шагов (создать + назначить роль +
  отправить событие), оборачивайте `DB::transaction(fn () => ...)`. Частичный провал
  не должен оставлять «полузаписанную» сущность. Пример: `UserService::create`.
- **Нарушение правила → исключение**, а не `false`/`null`. Исключение нельзя забыть
  обработать, в отличие от кода возврата.
- Если сервис только дергает модель построчно — он лишний, достаточно Action.
  Не создавайте «пустые» сервисы ради красоты папок.

---

## 9. Шаг 6 — Action (сценарий)

Action — тонкий оркестратор одного пользовательского намерения.

```php
<?php

namespace App\Actions\Categories;

use App\Models\Category;
use App\Services\Categories\CategoryService;
use App\Support\Actions\Action;

/**
 * Сценарий: создание категории.
 */
final class CreateCategoryAction extends Action
{
    public function __construct(private readonly CategoryService $categories) {}

    /**
     * @param array{name: string, description?: string|null} $attributes
     */
    public function handle(array $attributes): Category
    {
        return $this->categories->create($attributes);
    }
}
```

- Наследуется от `App\Support\Actions\Action` (базовый класс-маркер; он нужен,
  чтобы не терять типизацию возвращаемого значения).
- **Один публичный метод `handle()`** — иначе это уже два сценария, и их надо разделить.
- `final` + `private readonly` зависимости — проектный стиль.
- Типизированный PHPDoc `@param` с точной формой массива (`array{name: string}`) —
  Larastan проверит, что вы не читаете несуществующий ключ.
- В Action нет валидации и нет `response()` — только «взять данные → позвать сервис».

### 9.1. Аудит: Action вызывает `AuditLogger`

Если Action меняет данные или сессию (создание/обновление/удаление, назначение
роли, вход/выход), после успешной операции он обязан записать событие в журнал.
Единственная точка записи — `App\Services\Audit\AuditLogger`; контроллеры и модели
журнал не пишут.

```php
<?php

namespace App\Actions\Categories;

use App\Models\Category;
use App\Services\Audit\AuditLogger;
use App\Services\Categories\CategoryService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

final class CreateCategoryAction extends Action
{
    public function __construct(
        private readonly CategoryService $categories,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param array{name: string, description?: string|null} $attributes
     */
    public function handle(array $attributes): Category
    {
        $category = $this->categories->create($attributes);

        $this->audit->log(AuditAction::CategoryCreated, $category, [
            'name' => $category->name,
        ]);

        return $category;
    }
}
```

Правила:

- Вызов — **после** успешной мутации. Если сервис бросил исключение, события
  не было и журнал не пишется.
- В `properties` попадают только поля из белого списка (`from`, `to`, `fields`,
  `name`, `role`, `device_name`). Пароли, токены и произвольные данные туда
  не передаются — `AuditLogger` их отбросит.
- Новый код действия добавляется в enum `App\Support\Audit\AuditAction`,
  в фильтр `action` контракта (`contracts/openapi.yaml`) и в тесты.
- Контекст (исполнитель, роль, маршрут, IP, `X-Request-Id`, статус) сервис
  собирает сам из request-скоупа — Action про HTTP не знает.
- Для входа/выхода текущий пользователь ещё (или уже) не в `Auth::user()`,
  поэтому causer передаётся явно:
  `$this->audit->log(AuditAction::UserAuthenticated, $user, [], $user)`.
- `audit_logs` — неизменяемый журнал: **без** `softDeletes()` и `timestamps()`,
  модель объявляет `public $timestamps = false`.
- Код `CategoryCreated` в примере условный (сущность Category — учебная): в
  текущем `AuditAction` есть только `user.*` и `role.*`.

---

## 10. Шаг 7 — FormRequest (валидация)

### 10.1. Зачем отдельный класс

`FormRequest` выполняется **до** входа в метод контроллера: если данные не прошли,
Laravel сам отдаст `422` с полями ошибок, а контроллер не запустится.
Плюсы: валидацию видно в отдельном файле, её можно тестировать, и она не размазана
по контроллеру.

```powershell
.\dev.ps1 artisan make:request Categories/StoreCategoryRequest
```

### 10.2. Create

```php
<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    /**
     * Разрешено ли это действие? false → 403.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories')->whereNull('deleted_at')],
        ];
    }

    /**
     * Человеческие сообщения (проект отвечает пользователю по-русски).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Укажите название категории.',
        ];
    }
}
```

Разбор:

- **`authorize()`** — права на действие. Здесь проверяют роль/владельца.
  Не путать с middleware: `authorize` отвечает «можно **этому** пользователю
  **это** делать», middleware — «нужна роль `admin` вообще на маршруте».
  Если проверка зависит от модели из маршрута (`$this->route('category')`) —
  используйте её здесь.
- **`rules()`** — массив правил. Формы записи:
  - `['required', 'string', 'max:255']` — список правил (предпочтительно в проекте);
  - `'required|string|max:255'` — то же через `|`;
  - `Rule::unique('categories')->whereNull('deleted_at')` — правила-объекты
    для тонких условий (частичная уникальность, `ignore`).
- **`nullable` vs `sometimes`**:
  - `nullable` — ключ может прийти, но значение может быть `null`;
  - `sometimes` — ключ может отсутствовать вовсе (частичное обновление).
- **Уникальность при обновлении** обязательно с исключением текущей записи:

```php
Rule::unique('categories', 'slug')->ignore($this->route('category')),
```

  Без `ignore` обновление записи, где slug не менялся, получит `422` «уже занят».
- **`exists`** — ссылочная целостность:

```php
'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
```

- **Массивы**: `'items' => ['required', 'array', 'max:50']`,
  `'items.*.name' => ['required', 'string', 'max:255']`.
- **Только нужные поля**: `additionalProperties: false` в контракте означает, что
  лишние ключи в ответе/запросе — ошибка. `validated()` возвращает ровно поля из
  `rules()`, поэтому в Action передавайте `$request->validated()`, а не `all()`.
- **Парсинг чисел из query**: `per_page` приходит строкой; валидация
  `['integer', 'min:1', 'max:100']` не превращает её в `int` — приводите явно
  (`(int)` в Action, как в `ListRolesAction`).

### 10.3. Update

```php
public function rules(): array
{
    return [
        'name' => ['sometimes', 'required', 'string', 'max:255'],
        'description' => ['nullable', 'string', 'max:5000'],
    ];
}
```

`PUT` в проекте означает «полное обновление присланными полями», но поля помечаются
`sometimes`, чтобы можно было менять одно поле. Паттерн из `UpdateUserRequest`:
опциональные поля (`password`) — `['sometimes', 'nullable', ...]`, а сервис трактует
`null` как «не менять» (`UserService::update`).

### 10.4. Index (параметры списка)

```php
public function rules(): array
{
    return [
        'search' => ['nullable', 'string', 'max:255'],
        'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
    ];
}
```

`authorize()` для чтения — обычно `true` (доступ ограничивает middleware `auth:sanctum`).

---

## 11. Шаг 8 — Resource (формат ответа)

`Resource` — единственная точка, где решается, **какие поля видит клиент**.

```php
<?php

namespace App\Http\Resources;

use App\Models\Category;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Category $category */
        $category = $this->resource;

        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'created_at' => $this->toIso8601($category->created_at),
            'updated_at' => $this->toIso8601($category->updated_at),
        ];
    }

    private function toIso8601(DateTimeInterface|string|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = $value instanceof DateTimeInterface ? $value : new \DateTimeImmutable($value);

        return $value->format(DATE_ATOM);
    }
}
```

Правила из проекта (`UserResource`, `RoleResource`):

- **Белый список полей.** Ресурс обязан скрыть `password`, токены, `deleted_at`,
  служебные колонки. Модель может содержать новое поле — клиент его не увидит,
  пока вы не добавите его в ресурс и в контракт.
- **Даты — ISO-8601** (`DATE_ATOM`) или `null`. Фронт парсит `Date`, а не «2026-12-03 10:15».
- **Обёртка `{ "data": {...} }`** создаётся `JsonResource` автоматически —
  не оборачивайте руками (получится `data.data`).
- **Коллекция/пагинация**: `CategoryResource::collection($paginator)` —
  Laravel сохранит `links` и `meta` из пагинатора.
- **Вложенные сущности** — через `whenLoaded`, чтобы не словить N+1 и не дёргать
  связь, если она не загружена:

```php
'products' => ProductResource::collection($this->whenLoaded('products')),
```

- **Производные поля** (например, единственная роль) выносите в `private`-метод
  ресурса — так их можно типизировать для Larastan (`UserResource::roleName`).
- В ресурсе нет запросов к БД, кроме ленивой загрузки связей модели.

---

## 12. Шаг 9 — контроллер

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Categories\CreateCategoryAction;
use App\Actions\Categories\DeleteCategoryAction;
use App\Actions\Categories\ListCategoriesAction;
use App\Actions\Categories\UpdateCategoryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\IndexCategoriesRequest;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * CRUD категорий. Контроллер не содержит бизнес-логики:
 * только Request → Action → Resource.
 */
class CategoryController extends Controller
{
    /** GET /api/v1/categories */
    public function index(IndexCategoriesRequest $request, ListCategoriesAction $action): AnonymousResourceCollection
    {
        return CategoryResource::collection($action->handle($request->validated()));
    }

    /** POST /api/v1/categories */
    public function store(StoreCategoryRequest $request, CreateCategoryAction $action): JsonResponse
    {
        $category = $action->handle($request->validated());

        // 201 выставляется ЯВНО: ресурс сам по себе отдаёт 200.
        return CategoryResource::make($category)->response()->setStatusCode(201);
    }

    /** GET /api/v1/categories/{category} */
    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category);
    }

    /** PUT /api/v1/categories/{category} */
    public function update(UpdateCategoryRequest $request, Category $category, UpdateCategoryAction $action): CategoryResource
    {
        return new CategoryResource($action->handle($category, $request->validated()));
    }

    /** DELETE /api/v1/categories/{category} */
    public function destroy(Category $category, DeleteCategoryAction $action): Response
    {
        $action->handle($category);

        return response()->noContent();
    }
}
```

Что здесь происходит:

- **Type-hint в сигнатуре = внедрение зависимости.** Laravel сам создаст Action и
  выполнит валидацию `FormRequest` до входа в метод. Ничего не «дёргается» вручную.
- **`Category $category` — route model binding.** Для маршрута
  `/categories/{category}` Laravel найдёт запись по `id` и отдаст модель;
  если записи нет — **сам вернёт 404**. Поэтому в `show()` нет проверок.
  Soft-deleted запись не находится (глобальный scope) → `404`, что и нужно.
- **Нет `->validate()` внутри метода** — валидация уже в `FormRequest`.
- **Нет `DB::` / `Model::where()` внутри метода** — это работа Action/Service.
- **Возврат — Resource или `Response`**, а не массив и не `json_encode`.
- **Коды ответов**: создание — `201`, удаление — `204 noContent`, остальные — `200`.
  `201` **не появляется сам**: `Resource`/`ResourceCollection` всегда отдают `200`,
  поэтому в `store()` статус ставится явно — `->response()->setStatusCode(201)`
  (так же сделано в `UserController::store`). В тестах этому соответствует
  `assertCreated()`.

> ⚠️ `apiResource` генерирует маршруты под конкретные имена методов
> (`index/store/show/update/destroy`). Назвав метод `remove()` вместо `destroy()`,
> вы получите «Route not defined» при генерации URL.

---

## 13. Шаг 10 — маршруты и доступ

`routes/api.php`:

```php
use App\Http\Controllers\Api\V1\CategoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // ... auth, users, roles

    // CRUD категорий: create/edit исключены — это не HTTP-эндпоинты.
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::apiResource('/categories', CategoryController::class)
            ->except(['create', 'edit']);
    });
});
```

- `apiResource` даёт: `GET /categories`, `POST /categories`, `GET /categories/{category}`,
  `PUT|PATCH /categories/{category}`, `DELETE /categories/{category}`.
  Имена маршрутов — стандартные (`categories.index`, `categories.store`, ...).
- `->except(['create','edit'])` — эти два маршрута нужны только для HTML-форм; в API их нет.
- **Порядок middleware:** `['auth:sanctum', 'role:admin']` — сначала аутентификация,
  потом роль. Перестановка даст `403` вместо `401` для анонима.
- Ограничение по роли на всём маршруте:

```php
Route::middleware(['auth:sanctum', 'role:admin'])->group(/* ... */);
```

  Алиасы `role:` / `permission:` / `role_or_permission:` зарегистрированы в
  `bootstrap/app.php` (пакет их не добавляет).
- **Действие вне CRUD** — отдельный маршрут с понятным именем
  (как `PUT /users/{user}/role`):

```php
Route::put('/categories/{category}/archive', [CategoryController::class, 'archive'])
    ->name('api.v1.categories.archive');
```

- **Проверка результата:**

```powershell
.\dev.ps1 artisan route:list --path=categories
```

---

## 14. Шаг 11 — доменные исключения

Если правило нельзя выразить валидацией «поле ↔ таблица», сервис бросает
доменное исключение, а `bootstrap/app.php` превращает его в HTTP-ответ.

```php
<?php

namespace App\Exceptions;

use DomainException;

/**
 * Категорию нельзя удалить, пока к ней привязаны товары.
 */
class CategoryNotEmptyException extends DomainException
{
    public function __construct(string $message = 'В категории есть товары, удалите их сначала.')
    {
        parent::__construct($message);
    }
}
```

Регистрация (примеры рядом — `UserRoleRequiredException`, `RoleInUseException`):

```php
// bootstrap/app.php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->render(function (CategoryNotEmptyException $e, Request $request) {
        return response()->json(['message' => $e->getMessage()], 409);
    });
})
```

Как выбрать код:

| Ситуация | Код | Где формируется |
|---|---|---|
| Не прошло правило поля (`required`, `max`, `unique`, `exists`) | `422` | `FormRequest` |
| Правила **между сущностями** (пустая роль, slug занят гонкой) | `422` | доменное исключение + `errors: {поле: [...]}` |
| Не авторизован | `401` | `auth:sanctum` |
| Авторизован, но нет права | `403` | `authorize()` или `role:` |
| Нет записи | `404` | route model binding |
| Конфликт состояния (роль назначена, категория непуста) | `409` | доменное исключение |
| Слишком много запросов | `429` | `throttle:` |

Формат тела ошибки един для всего API:

```json
{ "message": "В категории есть товары, удалите их сначала." }
```

```json
{ "message": "The given data was invalid.", "errors": { "name": ["Укажите название категории."] } }
```

Фронт читает `errors` и раскладывает по полям формы (`ApiError.fieldErrors`).

---

## 15. Шаг 12 — тесты

Тесты — часть фичи, а не «потом». `.\dev.ps1 qa` без тестов не проходит.

### 15.1. Что обязательно проверить на каждый CRUD-эндпоинт

| Кейс | Ожидание |
|---|---|
| Успешное действие с валидными данными | `200/201/204` |
| Без токена | `401` |
| Токен не-админа (если есть `authorize`/`role:`) | `403` |
| Несуществующий id | `404` |
| Пустое/некорректное поле | `422` + имя поля в `errors` |
| Уникальность / чужая запись | `422` |
| Мягкое удаление | `204`, записи нет в списке, `assertSoftDeleted` |
| Мутабельное действие | в `audit_logs` появилась запись с ожидаемым `action` (`assertDatabaseHas`) |
| Ответ не содержит секретов | `assertJsonMissingPath('data.password')` |

### 15.2. Пример файла

```php
<?php

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| GET /api/v1/categories
|--------------------------------------------------------------------------
*/

it('returns paginated categories', function () {
    $admin = User::factory()->role('admin')->create();
    Category::factory()->count(3)->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/categories')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [['id', 'name', 'slug', 'description', 'created_at', 'updated_at']],
            'links',
            'meta' => ['current_page', 'per_page', 'total'],
        ]);
});

it('requires authentication', function () {
    $this->getJson('/api/v1/categories')->assertUnauthorized();
});

/*
|--------------------------------------------------------------------------
| POST /api/v1/categories
|--------------------------------------------------------------------------
*/

it('creates a category', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/categories', ['name' => 'Backend', 'description' => 'Сервер'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Backend')
        ->assertJsonPath('data.slug', 'backend');
});

it('rejects an empty name', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/categories', ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
});

/*
|--------------------------------------------------------------------------
| DELETE /api/v1/categories/{category}
|--------------------------------------------------------------------------
*/

it('soft deletes a category', function () {
    $admin = User::factory()->role('admin')->create();
    $category = Category::factory()->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/categories/{$category->id}")
        ->assertNoContent();

    $this->assertSoftDeleted('categories', ['id' => $category->id]);
});
```

Приёмы:

- `uses(RefreshDatabase::class)` — чистая БД на каждый тест. В `tests/Pest.php` она
  уже подключена ко всему каталогу `Feature` (`pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature')`),
  поэтому в тестах `Feature` строку можно опустить. Для `Unit` она **не** подключена.
- `withToken(...)` + `createToken(...)` — путь Sanctum, как реально ходит фронт.
  `actingAs($user, 'sanctum')` тоже работает, но не проверяет middleware токена.
- `assertJsonValidationErrors('name')` — проверяет, что фронт получит ошибку **на поле**,
  а не просто `422`.
- Тесты на **правило** (slug, инвариант роли) кладите в `tests/Unit` — без HTTP,
  вызовом сервиса. Тесты на **эндпоинт** — в `tests/Feature/Api`.
- `tests/Unit` не должен оставаться пустым каталогом (в нём лежит `.gitkeep`),
  иначе Pest падает на запуске.

### 15.3. Запуск

```powershell
.\dev.ps1 test                                   # весь Pest
.\dev.ps1 test --filter=Category                 # только тесты новой сущности
.\dev.ps1 qa                                     # pint + phpstan + pest
```

`.\dev.ps1 test` выполняет `./vendor/bin/pest` внутри контейнера `core` и передаёт
аргументы дальше, поэтому `--filter=` работает. Команда `composer test` сначала
чистит кеш конфигурации, затем запускает `artisan test` — фильтры удобнее задавать
обёрткой `dev.ps1`.

---

## 16. Шаг 13 — контракт

### 16.1. `contracts/openapi.yaml`

Добавьте тег, пути и схемы. Фрагменты — по образцу существующих разделов `users`/`roles`:

```yaml
  /api/v1/categories:
    get:
      operationId: listCategories
      tags: [categories]
      summary: Список категорий
      security:
        - sanctum: []
      parameters:
        - name: search
          in: query
          description: Поиск по имени или slug
          required: false
          schema: { type: string, maxLength: 255 }
        - name: per_page
          in: query
          description: Количество записей на странице (1–100)
          required: false
          schema: { type: integer, minimum: 1, maximum: 100, default: 20 }
      responses:
        '200':
          description: Страница категорий
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/CategoryListResponse'
        '401':
          description: Требуется аутентификация
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/Error'
    post:
      operationId: createCategory
      tags: [categories]
      summary: Создать категорию
      security:
        - sanctum: []
      requestBody:
        required: true
        content:
          application/json:
            schema:
              $ref: '#/components/schemas/CategoryCreateRequest'
      responses:
        '201':
          description: Категория создана
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/CategoryEnvelope'
        '401': { description: Требуется аутентификация }
        '422': { description: Ошибка валидации }

  /api/v1/categories/{category}:
    get:
      operationId: getCategory
      tags: [categories]
      summary: Получить категорию
      security:
        - sanctum: []
      parameters:
        - $ref: '#/components/parameters/CategoryId'
      responses:
        '200': { description: Категория, content: { application/json: { schema: { $ref: '#/components/schemas/CategoryEnvelope' } } } }
        '404': { description: Нет такой категории }
    put:
      operationId: updateCategory
      tags: [categories]
      summary: Обновить категорию
      security:
        - sanctum: []
      parameters:
        - $ref: '#/components/parameters/CategoryId'
      requestBody:
        required: true
        content:
          application/json:
            schema:
              $ref: '#/components/schemas/CategoryUpdateRequest'
      responses:
        '200': { description: Обновлена }
        '422': { description: Ошибка валидации }
    delete:
      operationId: deleteCategory
      tags: [categories]
      summary: Удалить категорию (мягко)
      security:
        - sanctum: []
      parameters:
        - $ref: '#/components/parameters/CategoryId'
      responses:
        '204': { description: Удалена }
        '404': { description: Нет такой категории }
```

Параметр пути `category` описывается через `$ref` на новый `components/parameters`
по образцу существующих `UserId` / `RoleId`:

```yaml
components:
  parameters:
    CategoryId:
      name: category
      in: path
      required: true
      description: ID категории
      schema:
        type: integer
        format: int64
```

```yaml
```yaml
components:
  schemas:
    Category:
      type: object
      required: [id, name, slug]
      additionalProperties: false
      properties:
        id:
          type: integer
          format: int64
          examples:
            - 1
        name: { type: string }
        slug: { type: string }
        description:
          type: [string, 'null']
        created_at: { type: string, format: date-time }
        updated_at: { type: string, format: date-time }

    CategoryEnvelope:
      type: object
      required: [data]
      properties:
        data:
          $ref: '#/components/schemas/Category'

    CategoryListResponse:
      type: object
      required: [data, links, meta]
      additionalProperties: false
      properties:
        data:
          type: array
          items:
            $ref: '#/components/schemas/Category'
        links:
          type: object
          properties:
            first: { type: string, format: uri }
            last: { type: string, format: uri }
            prev: { type: [string, 'null'], format: uri }
            next: { type: [string, 'null'], format: uri }
        meta:
          type: object
          required: [current_page, last_page, per_page, total]
          properties:
            current_page: { type: integer }
            from: { type: [integer, 'null'] }
            last_page: { type: integer }
            per_page: { type: integer }
            to: { type: [integer, 'null'] }
            total: { type: integer }

    CategoryCreateRequest:
      type: object
      additionalProperties: false
      required: [name]
      properties:
        name: { type: string, maxLength: 255 }
        description:
          type: [string, 'null']
          maxLength: 5000

    CategoryUpdateRequest:
      type: object
      additionalProperties: false
      properties:
        name: { type: string, maxLength: 255 }
        description:
          type: [string, 'null']
          maxLength: 5000
```

Схемы обёрток и ошибок переиспользуйте существующие: для одного объекта —
`<Сущность>Envelope` (по образцу `UserEnvelope` / `RoleEnvelope`), для ошибок —
`Error` (просто `message`) и `ValidationError` (`message` + `errors`). В ответах
`401`/`403`/`404` ссылайтесь на `Error`, в `422` — на `ValidationError`, как сделано
в разделах `users` и `roles`.

```

Требования (нарушение — падение CI):

- У каждого пути — `operationId`, `tags`, `responses` с описанием.
- `additionalProperties: false` — в схемах запросов и в схемах сущностей
  (в существующих `User`, `Role` так).
- nullable-поля — `type: [string, 'null']` (OpenAPI 3.1), а не `nullable: true`.
- Даты — `format: date-time`; `id` — `type: integer`.
- `info.version` повышается: **минор** — новые поля/эндпоинты,
  **мажор** — удаление/переименование/смена типа.
- Линт: `npx --yes @stoplight/spectral-cli@6 lint contracts/openapi.yaml`
  (правила — в `.spectral.yaml` **в корне монорепо**, не в `contracts/`).

### 16.2. `contracts/CHANGELOG.md`

```markdown
```markdown
## [0.6.0]

### Добавлено
- `GET|POST /api/v1/categories`, `GET|PUT|DELETE /api/v1/categories/{category}`.
- Схемы `Category`, `CategoryEnvelope`, `CategoryListResponse`,
  `CategoryCreateRequest`, `CategoryUpdateRequest`.
```

Версия берётся следующая после текущей `info.version` (сейчас в контракте `0.5.0`,
значит новые эндпоинты — `0.6.0`). Не забудьте поднять `info.version` в самом
`openapi.yaml`.

```

### 16.3. Снимок схемы из кода

```powershell
.\dev.ps1 openapi    # artisan scramble:export -> contracts/generated/openapi.json
```

CI (`drift`-job в `.github/workflows/contracts.yml`) сверяет эндпоинты кода
с контрактом через `scripts/check-openapi-drift.php` и падает, если в коде есть
эндпоинт, которого нет в `openapi.yaml`. Отсюда: **сделали маршрут — опишите его
в контракте в этом же PR.**

---

## 17. Шаг 14 — фронтенд

Порядок строго такой (иначе типы не сойдутся):

1. **Перегенерировать типы** из контракта — `npm run generate:api`
   (`openapi-typescript ../../contracts/openapi.yaml -o src/api/schema.d.ts`).
   Правки в `src/api/schema.d.ts` руками запрещены — файл генерируется.
   Как выполнить генерацию в Docker — см. 17.1 ниже.
2. **Алиасы типов** в `src/api/types.ts`:
   `export type Category = components['schemas']['Category']`.
3. **api-слой** `src/api/categories.ts` — функции-обёртки над `request()`:
   `fetchCategories`, `createCategory`, `deleteCategory` (образец — `src/api/users.ts`).
4. **Моки MSW** — `src/mocks/data.ts` (демо-данные) и `src/mocks/handlers.ts`
   (обработчики). Фронт должен работать **без бэкенда**, поэтому моки описывают
   те же коды: `401`, `403`, `404`, `409`, `422` с полем `errors`.
5. **Страница** `src/pages/CategoriesPage.vue` + пункт меню и маршрут в `src/router`.
6. **Проверка:** `.\dev.ps1 npm admin run type-check` (`vue-tsc --build`).
   npm-скрипт `lint` в `frontend/admin/package.json` не объявлен — строгой проверкой
   типов считается `type-check`; при появлении ESLint шаг добавляется сюда.

### 17.1. Генерация типов: тонкость с путями

`generate:api` обращается к `../../contracts/openapi.yaml`. С хоста путь рабочий.
Контейнер `admin` монтирует только `frontend/admin`, поэтому изнутри контейнера
`contracts/` не виден, и скрипт упадёт. Тогда копируют контракт во `frontend/admin`
и вызывают генератор напрямую:

```powershell
Copy-Item contracts\openapi.yaml frontend\admin\_openapi.tmp.yaml
docker compose -f infra/docker-compose.yml exec admin node_modules/.bin/openapi-typescript _openapi.tmp.yaml -o src/api/schema.d.ts
Remove-Item frontend\admin\_openapi.tmp.yaml
```

Временный файл не коммитится: удалите его сразу, `git status` обязан быть чистым.

Запреты из `frontend/agents.md`: не писать типы API руками, не использовать
секреты бэкенда, не обращаться к БД/`.env` сервиса.

---

## 18. Шаг 15 — финальная проверка

```powershell
.\dev.ps1 qa                                # pint --test + phpstan + pest
.\dev.ps1 env-check                         # совпадение DB_* между infra/.env и services/core/.env
.\dev.ps1 openapi                           # обновить снимок contracts/generated/openapi.json
.\dev.ps1 npm admin run type-check          # фронт
npx --yes @stoplight/spectral-cli@6 lint contracts/openapi.yaml
git status                                  # временных файлов (_openapi.tmp.yaml, *.log) быть не должно
git ls-files | findstr /i ".env"            # в индексе только *.example
```

`qa` = `composer qa` в контейнере `core`: **Pint** (формат) → **Larastan level 6**
(типы/PHPDoc) → **Pest** (тесты, через `artisan test`). Все три обязаны быть зелёными.

Перед коммитом:

- `.env`, `.env.testing` — никогда; шаблоны `.env.example`, `.env.testing.example` — да.
- Вложенные `.git` в подкаталогах не создавать (ломает `git subtree split`).
- Ветка `main`, коммит по смыслу: `feat(categories): add CRUD endpoints`.

---

## 19. Чек-лист CRUD

Отмечайте по мере работы. Пустого пункта быть не должно.

**Бэкенд**
- [ ] Миграция `create_<plural>_table`: `id`, поля, `timestamps()`, (нужно?) `softDeletes()`, уникальности
- [ ] `down()` написана и осмысленна
- [ ] `.\dev.ps1 migrate` прошла
- [ ] Модель: `#[Fillable]`, `SoftDeletes` (если `deleted_at`), `casts()`, PHPDoc `@property`
- [ ] Фабрика: `definition()` валиден, уникальные колонки через `fake()->unique()`, состояния
- [ ] Сидер (если нужны демо-данные) идемпотентен
- [ ] Сервис: правила, транзакции, доменные исключения
- [ ] Action на каждое действие: `List…`, `Show…` (если нужна логика), `Create…`, `Update…`, `Delete…`
- [ ] Мутабельные Action пишут событие в журнал через `AuditLogger` (см. 9.1)
- [ ] `FormRequest`: `Store…`, `Update…`, `Index…` + `authorize()` + `messages()`
- [ ] `Resource`: белый список полей, ISO-8601 даты, без секретов
- [ ] Контроллер: только Request → Action → Resource
- [ ] Маршруты в `routes/api.php`, именованные, нужные `middleware`
- [ ] `route:list` показывает ожидаемые URL
- [ ] Доменные исключения обработаны в `bootstrap/app.php` (код + формат тела)
- [ ] Тесты: успех + `401`/`403`/`404`/`422` + мягкое удаление
- [ ] `.\dev.ps1 qa` зелёный

**Контракт**
- [ ] Пути и схемы в `contracts/openapi.yaml`
- [ ] `operationId`, `tags`, `additionalProperties: false`
- [ ] `info.version` повышен, запись в `CHANGELOG.md`
- [ ] Spectral без ошибок
- [ ] `.\dev.ps1 openapi` — снимок обновлён

**Фронтенд**
- [ ] `schema.d.ts` перегенерирован (не отредактирован руками)
- [ ] Алиасы в `types.ts`
- [ ] Функции в `src/api/<plural>.ts`
- [ ] Моки `data.ts` + `handlers.ts` (включая ошибки)
- [ ] Страница/форма + маршрут и пункт меню
- [ ] `npm run type-check` зелёный

**Git**
- [ ] В индексе нет `.env` (только `*.example`)
- [ ] Нет вложенных `.git`
- [ ] Коммит описывает фичу целиком (код + тесты + контракт + фронт)

---

## 20. Частые ошибки и ловушки

| Ошибка | Чем выглядит | Как правильно |
|---|---|---|
| Забыл `#[Fillable]` | `create()` сохраняет только `id` и даты, поля пустые | перечислить поля в атрибуте |
| `unique` без `ignore` в `update` | `422` «уже занято» при сохранении без изменения поля | `Rule::unique('table','col')->ignore($this->route('model'))` |
| `unique` на мягко удалённых | нельзя переиспользовать имя после удаления | частичный индекс `where deleted_at is null` + `Rule::unique()->whereNull('deleted_at')` |
| Миграцию переписали после коммита | у коллеги новая колонка не появилась, тесты падают | новая миграция `add_...` |
| Логика в контроллере | тесты правила невозможны без HTTP | вынести в Service, вызвать из Action |
| `roles` массивом, когда инвариант «одна роль» | второй `assignRole` падает на индексе | `UserRoleService::assign()` (замена), а не добавление |
| Мутабельный Action не пишет в журнал | инцидент без следов: кто и когда менял — неизвестно | `AuditLogger::log()` после успешной мутации (9.1) |
| Модель журнала без `public $timestamps = false` | `SQLSTATE[42703]: column "updated_at" does not exist` | `audit_logs` без `timestamps()`, время — `occurred_at` |
| Guard ролей читается из конфига в запросе | `role:admin` ищет роль на guard `sanctum`, всегда `403` | `Role::GUARD` + `User::$guard_name` зафиксированы |
| `configure()` в фабрике `protected` | `Fatal Error: Access level` | в Laravel 13 он `public` |
| Ответ отдаёт модель напрямую | в JSON попал `password`, `deleted_at` | всегда через `Resource` |
| Дата «`2026-12-03 10:15:00`» в ответе | фронт не может распарсить `Date` | `DATE_ATOM` (ISO-8601) или `null` |
| `return response()->json(['data' => ...])` | двойная обёртка `data.data` | вернуть `new XResource($model)` |
| Фронт «чинит» тип правкой `schema.d.ts` | на следующей генерации потеряется | править `contracts/openapi.yaml`, перегенерировать |
| Контракт и код разошлись | CI `drift` падает | описывать эндпоинт в контракте в том же PR |
| Команда в PowerShell с `&&` | «не является допустимым разделителем» | `cmd1; if ($?) { cmd2 }` или `;` |
| `artisan tinker` с `\$` в команде | синтаксическая ошибка парсера | положить скрипт в файл и выполнить `php файл.php` |
| Забыл `withTrashed()` при поиске по slug | «занято» для удалённой записи | решить явно: с удалёнными или без |
| Тест без токена проверяет только `assertOk` | `401`-регрессия не поймана | добавить `assertUnauthorized()` |
| `.\dev.ps1 fresh --seed` | сиды не накатились: обёртки `fresh`/`seed` **не передают** аргументы в artisan | `.\dev.ps1 fresh` и затем `.\dev.ps1 artisan migrate:fresh --seed` (или `.\dev.ps1 seed` отдельно) |

### 20.1. Если что-то упало — порядок разбора

1. Прочитайте **первое** сообщение об ошибке, а не стек целиком: там имя класса и суть.
2. `404` при существующем маршруте → проверьте `route:list`, опечатку в URL, имя параметра.
3. `403` вместо `401` → порядок middleware или `authorize()` вернул `false`.
4. `422` без понятной причины → посмотрите `errors` в теле: там имя поля.
5. `500` «Class ... not found» → `composer dump-autoload`; «Unable to resolve» →
   нет привязки в `AppServiceProvider`.
6. Ошибка на миграции → откатитесь (`migrate:rollback --step=1`) и правьте **новую**
   миграцию; не редактируйте применённую.
7. Тест зелёный локально, красный в CI → проверьте, что сиды/фабрики не зависят от
   порядка, и что `RefreshDatabase` подключён.

---

## 21. Глоссарий

| Термин | Значение |
|---|---|
| **CRUD** | Create / Read / Update / Delete — четыре базовых операции над сущностью |
| **Эндпоинт** | пара «метод + URL» (`POST /api/v1/categories`) |
| **Миграция** | версионируемое изменение схемы БД |
| **pivot-таблица** | связующая таблица «многие-ко-многим» (`model_has_roles`) |
| **Soft delete** | запись помечается `deleted_at` и остаётся в таблице |
| **Route model binding** | Laravel подставляет модель в метод по `id` из URL |
| **FormRequest** | класс валидации, выполняемый до контроллера |
| **Resource** | класс, превращающий модель в JSON ответа |
| **DTO** | объект-носитель данных для возврата нескольких значений (`IssuedTokenData`) |
| **Guard** | способ аутентификации, к которому привязаны роли (`web`, `sanctum`) |
| **Sanctum token** | Bearer-токен API: `Authorization: Bearer 1\|xxxx` |
| **Envelope** | обёртка ответа `{ "data": ... }` |
| **N+1** | один запрос за списком + по запросу на каждую запись; лечится `with()` |
| **Контракт** | `contracts/openapi.yaml` — источник истины формата API |
| **Снимок схемы** | `contracts/generated/openapi.json` — OpenAPI, экспортированный из кода |
| **Pint / Larastan / Pest** | форматирование / статический анализ / тесты |
| **CI drift** | расхождение эндпоинтов кода и контракта, ловится в CI |

---

## 22. Шаблон-заготовка (копировать отсюда)

Минимальный набор файлов для новой сущности `<Entity>` (`<entity>` — нижний регистр,
`<entities>` — множественное). Замените имена и поля.

```php
// database/migrations/______create_entities_table.php
Schema::create('<entities>', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->timestamps();
    $table->softDeletes();
    $table->unique('id');
});
```

```php
// app/Models/<Entity>.php
#[Fillable(['name'])]
class <Entity> extends Model
{
    use HasFactory;
    use SoftDeletes;
}
```

```php
// database/factories/<Entity>Factory.php
/** @extends Factory<<Entity>> */
class <Entity>Factory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->words(3, true)];
    }
}
```

```php
// app/Services/<Entities>/<Entity>Service.php
class <Entity>Service
{
    public function create(array $attributes): <Entity> { /* ... */ }
    public function update(<Entity> $model, array $attributes): void { /* ... */ }
    public function delete(<Entity> $model): void { $model->delete(); }
}
```

```php
// app/Actions/<Entities>/Create<Entity>Action.php
final class Create<Entity>Action extends Action
{
    public function __construct(private readonly <Entity>Service $service) {}

    /** @param array{name: string} $attributes */
    public function handle(array $attributes): <Entity>
    {
        return $this->service->create($attributes);
    }
}
```

```php
// app/Http/Requests/<Entities>/Store<Entity>Request.php
class Store<Entity>Request extends FormRequest
{
    public function authorize(): bool { return $this->user()?->hasRole('admin') ?? false; }

    public function rules(): array { return ['name' => ['required', 'string', 'max:255']]; }
}
```

```php
// app/Http/Resources/<Entity>Resource.php
class <Entity>Resource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'created_at' => $this->resource->created_at?->format(DATE_ATOM),
        ];
    }
}
```

```php
// app/Http/Controllers/Api/V1/<Entity>Controller.php
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class <Entity>Controller extends Controller
{
    public function index(Index<Entities>Request $request, List<Entities>Action $action): AnonymousResourceCollection
    {
        return <Entity>Resource::collection($action->handle($request->validated()));
    }

    public function store(Store<Entity>Request $request, Create<Entity>Action $action): JsonResponse
    {
        // 201 ставится явно: Resource сам по себе отдаёт 200.
        return <Entity>Resource::make($action->handle($request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function show(<Entity> $<entity>): <Entity>Resource
    {
        return new <Entity>Resource($<entity>);
    }

    public function update(Update<Entity>Request $request, <Entity> $<entity>, Update<Entity>Action $action): <Entity>Resource
    {
        return new <Entity>Resource($action->handle($<entity>, $request->validated()));
    }

    public function destroy(<Entity> $<entity>, Delete<Entity>Action $action): Response
    {
        $action->handle($<entity>);

        return response()->noContent();
    }
}
```

```php
// routes/api.php
Route::middleware('auth:sanctum')->group(function (): void {
    Route::apiResource('<entities>', <Entity>Controller::class)
        ->except(['create', 'edit'])
        ->parameters(['<entities>' => '<entity>']);
});
```

И дальше по чек-листу: тесты → контракт → CHANGELOG → `.\dev.ps1 openapi` →
фронт → `.\dev.ps1 qa`.

---

### Куда смотреть живые примеры

| Тема | Файл |
|---|---|
| Полный CRUD + поиск + пагинация | `services/core/app/Http/Controllers/Api/V1/UserController.php` |
| Валидация с частичной уникальностью | `services/core/app/Http/Requests/Roles/StoreRoleRequest.php` |
| Инвариант на уровне схемы | `services/core/database/migrations/2026_12_02_120000_enforce_single_user_role.php` |
| Обязательная роль + транзакция | `services/core/app/Services/Users/UserService.php` |
| Роль как единственное поле ответа | `services/core/app/Http/Resources/UserResource.php` |
| Фабрика с состоянием роли | `services/core/database/factories/UserFactory.php` |
| Тесты эндпоинтов | `services/core/tests/Feature/Api/UserEndpointTest.php` |
| Формат контракта | `contracts/openapi.yaml` |
| api-слой фронта | `frontend/admin/src/api/users.ts` |
| Моки | `frontend/admin/src/mocks/handlers.ts` |
| Страница CRUD | `frontend/admin/src/pages/UsersPage.vue` |
