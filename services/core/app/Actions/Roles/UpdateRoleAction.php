<?php

namespace App\Actions\Roles;

use App\Models\Role;
use App\Support\Actions\Action;

/**
 * Сценарий: обновление роли.
 */
final class UpdateRoleAction extends Action
{
    /**
     * @param  array{name: string}  $attributes
     */
    public function handle(Role $role, array $attributes): void
    {
        $role->update([
            'name' => $attributes['name'],
        ]);
    }
}
