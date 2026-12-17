<?php

namespace App\Actions\Roles;

use App\Models\Permission;
use App\Support\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

/**
 * Сценарий: каталог прав доступа.
 */
final class ListPermissionsAction extends Action
{
    /**
     * @return Collection<int, Permission>
     */
    public function handle(): Collection
    {
        return Permission::query()
            ->orderBy('name')
            ->get();
    }
}
