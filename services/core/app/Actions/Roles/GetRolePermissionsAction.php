<?php

namespace App\Actions\Roles;

use App\Models\Role;
use App\Services\Roles\RolePermissionService;
use App\Support\Actions\Action;

/**
 * Сценарий: набор прав роли.
 */
final class GetRolePermissionsAction extends Action
{
    public function __construct(private readonly RolePermissionService $permissions) {}

    /**
     * @return list<string>
     */
    public function handle(Role $role): array
    {
        return $this->permissions->names($role);
    }
}
