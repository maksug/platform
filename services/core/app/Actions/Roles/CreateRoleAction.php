<?php

namespace App\Actions\Roles;

use App\Models\Role;
use App\Support\Actions\Action;

/**
 * Сценарий: создание роли.
 */
final class CreateRoleAction extends Action
{
    /**
     * @param  array{name: string}  $attributes
     */
    public function handle(array $attributes): Role
    {
        /** @var Role $role */
        $role = Role::create([
            'name' => $attributes['name'],
            'guard_name' => Role::GUARD,
        ]);

        return $role;
    }
}
