<?php

namespace App\Actions\Roles;

use App\Exceptions\RoleInUseException;
use App\Models\Role;
use App\Services\Audit\AuditLogger;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: удаление роли (soft delete).
 */
final class DeleteRoleAction extends Action
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws RoleInUseException роль назначена пользователям
     */
    public function handle(Role $role): void
    {
        if ($role->users()->exists()) {
            throw new RoleInUseException;
        }

        $name = $role->name;

        $role->delete();

        // Имя сохраняем в properties: после мягкого удаления роль может
        // быть переименована новым одноимённым созданием.
        $this->audit->log(AuditAction::RoleDeleted, $role, ['name' => $name]);
    }
}
