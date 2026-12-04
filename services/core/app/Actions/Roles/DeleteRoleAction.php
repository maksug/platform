<?php

namespace App\Actions\Roles;

use App\Exceptions\RoleInUseException;
use App\Models\Role;
use App\Support\Actions\Action;

/**
 * Сценарий: удаление роли (soft delete).
 */
final class DeleteRoleAction extends Action
{
    /**
     * @throws RoleInUseException роль назначена пользователям
     */
    public function handle(Role $role): void
    {
        if ($role->users()->exists()) {
            throw new RoleInUseException;
        }

        $role->delete();
    }
}
