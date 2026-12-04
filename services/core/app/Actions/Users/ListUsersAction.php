<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Support\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Сценарий: получение списка пользователей.
 *
 * Фильтрация по search (name / email) и пагинация. Глобальный scope
 * SoftDeletes уже исключает удалённые записи — deleted_at в выборке нет.
 */
final class ListUsersAction extends Action
{
    /**
     * @param  array{search?: string|null, per_page?: int|null}  $params
     * @return LengthAwarePaginator<int, User>
     */
    public function handle(array $params): LengthAwarePaginator
    {
        $query = User::query();

        $search = $params['search'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'ilike', '%'.$search.'%')
                    ->orWhere('email', 'ilike', '%'.$search.'%');
            });
        }

        return $query->with('roles')
            ->orderBy('id')
            ->paginate((int) ($params['per_page'] ?? 20));
    }
}
