<?php

namespace App\Actions\Roles;

use App\Models\Role;
use App\Support\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Сценарий: получение списка ролей.
 */
final class ListRolesAction extends Action
{
    /**
     * @param  array{search?: string|null, per_page?: int|null}  $params
     * @return LengthAwarePaginator<int, Role>
     */
    public function handle(array $params): LengthAwarePaginator
    {
        $query = Role::query();

        $search = $params['search'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where('name', 'ilike', '%'.$search.'%');
        }

        return $query->orderBy('id')
            ->paginate((int) ($params['per_page'] ?? 20));
    }
}
