<?php

namespace App\Actions\Roles;

use App\Models\Role;
use App\Services\Audit\AuditLogger;
use App\Services\Roles\RolePermissionService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: замена набора прав роли.
 *
 * Права роли — данные, но каждое право обязано быть в каталоге
 * `App\Support\Auth\Permission` (валидация запроса). Журнал фиксирует
 * переход набора, а не только итоговое состояние.
 */
final class UpdateRolePermissionsAction extends Action
{
    public function __construct(
        private readonly RolePermissionService $permissions,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<string>  $permissions
     * @return list<string> актуальные имена прав роли
     */
    public function handle(Role $role, array $permissions): array
    {
        $from = $this->permissions->names($role);

        $to = $this->permissions->sync($role, $permissions);

        if ($from !== $to) {
            $this->audit->log(AuditAction::RolePermissionsUpdated, $role, [
                'from' => $from,
                'to' => $to,
            ]);
        }

        return $to;
    }
}
