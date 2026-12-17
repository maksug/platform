<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Data\AuditContextData;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Kafka\KafkaService;
use App\Support\Audit\AuditAction;
use Illuminate\Database\Eloquent\Model;

/**
 * Единственная точка записи в журнал аудита.
 *
 * Вызывается из Action — сценарий уже знает намерение и результат.
 * Запись в БД синхронная (журнал — источник истины), публикация в Kafka —
 * best-effort side-channel: недоступный брокер не должен ронять сценарий.
 *
 * `properties` проходит через белый список ключей, поэтому пароли, токены
 * и прочие секреты физически не могут попасть в журнал.
 */
final class AuditLogger
{
    /**
     * Разрешённые ключи `properties`. Значения — только скаляры/списки строк,
     * никаких вложенных объектов и полных снимков модели.
     */
    private const ALLOWED_PROPERTIES = ['from', 'to', 'fields', 'name', 'role', 'device_name'];

    public function __construct(
        private readonly KafkaService $kafka,
        private readonly AuditContextData $context,
    ) {}

    /**
     * @param  Model|null  $subject  объект, над которым выполнено действие
     * @param  array<string, mixed>  $properties  контекст действия (белый список)
     * @param  User|null  $causer  кто выполнил, если он не совпадает с пользователем запроса (вход)
     */
    public function log(
        AuditAction $action,
        ?Model $subject = null,
        array $properties = [],
        ?User $causer = null,
    ): AuditLog {
        $clean = $this->sanitize($properties);

        $log = AuditLog::create([
            'action' => $action->value,
            'causer_id' => $causer !== null ? $causer->id : $this->context->causerId,
            'causer_role' => $causer !== null
                ? $causer->getRoleNames()->first()
                : $this->context->causerRole,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject !== null ? (int) $subject->getKey() : null,
            // Пустой массив храним как NULL: jsonb `[]` — это массив, а не
            // объект, и фронт получал бы разные типы для одного поля.
            'properties' => $clean === [] ? null : $clean,
            'route' => $this->context->route,
            'ip' => $this->context->ip,
            'user_agent' => $this->context->userAgent,
            'request_id' => $this->context->requestId,
            'status_code' => $this->context->statusCode,
            'occurred_at' => now(),
        ]);

        $this->kafka->produce((string) config('kafka.topics.audit_events'), [
            'event' => $action->value,
            'audit_log_id' => $log->id,
            'causer_id' => $log->causer_id,
            'causer_role' => $log->causer_role,
            'subject_type' => $log->subject_type,
            'subject_id' => $log->subject_id,
            'properties' => $log->properties,
            'request_id' => $log->request_id,
            'occurred_at' => $log->occurred_at->toIso8601String(),
        ]);

        return $log;
    }

    /**
     * Оставляет только разрешённые ключи. Значения `fields` — имена
     * изменённых атрибутов, не их значения.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function sanitize(array $properties): array
    {
        $clean = [];

        foreach (self::ALLOWED_PROPERTIES as $key) {
            if (! array_key_exists($key, $properties)) {
                continue;
            }

            $value = $properties[$key];

            if ($key === 'fields') {
                $clean[$key] = is_array($value)
                    ? array_values(array_map('strval', $value))
                    : [];

                continue;
            }

            if (is_array($value)) {
                // from/to могут быть списками строк (например, права роли):
                // сохраняем только плоский список строк, вложенность отбрасываем.
                $clean[$key] = array_is_list($value)
                    ? array_map('strval', $value)
                    : [];

                continue;
            }

            if ($value === null || is_scalar($value)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
