<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Запись журнала действий. Immut: создаётся один раз и не меняется.
 *
 * Модель сознательно не использует SoftDeletes — журнал не удаляется
 * приложением (исключение из общего правила, см. services/core/agents.md).
 * Связи с causer/subject намеренно не объявлены: журнал должен читаться
 * и после удаления пользователя или объекта.
 *
 * @property int $id
 * @property string $action
 * @property int|null $causer_id
 * @property string|null $causer_role
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $properties
 * @property string|null $route
 * @property string|null $ip
 * @property string|null $user_agent
 * @property string|null $request_id
 * @property int|null $status_code
 * @property Carbon $occurred_at
 */
#[Fillable([
    'action',
    'causer_id',
    'causer_role',
    'subject_type',
    'subject_id',
    'properties',
    'route',
    'ip',
    'user_agent',
    'request_id',
    'status_code',
    'occurred_at',
])]
class AuditLog extends Model
{
    /**
     * Журнал неизменяем: строки не обновляются, а время события хранится
     * в `occurred_at`. Колонок created_at/updated_at в таблице нет.
     */
    public $timestamps = false;

    /**
     * Сущности, которые умеет описывать журнал, и их внешние алиасы.
     * В API и фильтрах фронта ходит алиас (`user`), а не FQCN модели.
     *
     * @var array<string, class-string<Model>>
     */
    public const SUBJECT_TYPES = [
        'user' => User::class,
        'role' => Role::class,
        'menu_item' => MenuItem::class,
        'help_article' => HelpArticle::class,
    ];

    /**
     * FQCN модели по внешнему алиасу. Null, если алиас неизвестен.
     */
    public static function subjectClass(?string $alias): ?string
    {
        if ($alias === null) {
            return null;
        }

        return self::SUBJECT_TYPES[$alias] ?? null;
    }

    /**
     * Внешний алиас по FQCN модели. Null, если сущность не описана в журнале.
     */
    public static function subjectAlias(?string $class): ?string
    {
        if ($class === null) {
            return null;
        }

        $alias = array_search($class, self::SUBJECT_TYPES, true);

        return is_string($alias) ? $alias : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'status_code' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }
}
