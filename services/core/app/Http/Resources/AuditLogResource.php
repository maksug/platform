<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var AuditLog $log */
        $log = $this->resource;

        return [
            'id' => $log->id,
            'action' => $log->action,
            'causer_id' => $log->causer_id,
            'causer_role' => $log->causer_role,
            // Наружу — алиас (`user`), а не FQCN модели.
            'subject_type' => AuditLog::subjectAlias($log->subject_type),
            'subject_id' => $log->subject_id,
            'properties' => $log->properties,
            'route' => $log->route,
            'ip' => $log->ip,
            'user_agent' => $log->user_agent,
            'request_id' => $log->request_id,
            'status_code' => $log->status_code,
            'occurred_at' => $this->toIso8601($log->occurred_at),
        ];
    }

    private function toIso8601(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface
            ? $value->format(DATE_ATOM)
            : null;
    }
}
