<?php

namespace App\Actions\Roles;

use App\Models\Role;
use App\Services\Audit\AuditLogger;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: создание роли.
 */
final class CreateRoleAction extends Action
{
    public function __construct(private readonly AuditLogger $audit) {}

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

        $this->audit->log(AuditAction::RoleCreated, $role, ['name' => $role->name]);

        return $role;
    }
}
