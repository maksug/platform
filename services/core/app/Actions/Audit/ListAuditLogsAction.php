<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Support\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Сценарий: чтение журнала аудита.
 *
 * Фильтры: кто (causer_id), над чем (subject + subject_id), что (action),
 * период (from/to). Наружу отдаётся алиас субъекта (`user`), а не FQCN.
 */
final class ListAuditLogsAction extends Action
{
    /**
     * @param  array{causer_id?: int|null, subject?: string|null, subject_id?: int|null, action?: string|null, from?: string|null, to?: string|null, per_page?: int|null}  $params
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function handle(array $params): LengthAwarePaginator
    {
        $query = AuditLog::query();

        $causerId = $params['causer_id'] ?? null;

        if ($causerId !== null) {
            $query->where('causer_id', (int) $causerId);
        }

        $subjectClass = AuditLog::subjectClass($params['subject'] ?? null);

        if ($subjectClass !== null) {
            $query->where('subject_type', $subjectClass);

            $subjectId = $params['subject_id'] ?? null;

            if ($subjectId !== null) {
                $query->where('subject_id', (int) $subjectId);
            }
        }

        $action = $params['action'] ?? null;

        if (is_string($action) && $action !== '') {
            $query->where('action', $action);
        }

        $from = $params['from'] ?? null;

        if (is_string($from) && $from !== '') {
            $query->where('occurred_at', '>=', $from);
        }

        $to = $params['to'] ?? null;

        if (is_string($to) && $to !== '') {
            $query->where('occurred_at', '<=', $to);
        }

        // Последние действия сверху: журнал растёт только вперёд.
        return $query->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate((int) ($params['per_page'] ?? 20));
    }
}
