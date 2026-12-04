<?php

namespace App\Services\Users;

use App\Exceptions\UserRoleRequiredException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

/**
 * Бизнес-правило «один пользователь — одна роль».
 *
 * Роль назначается заменой: после вызова у пользователя ровно одна роль,
 * снять роль, не назначив новую, нельзя. Ограничение «не больше одной»
 * дублируется на уровне схемы частичным уникальным индексом в
 * `model_has_roles` — миграция enforce_single_user_role.
 */
class UserRoleService
{
    /**
     * @throws UserRoleRequiredException роль не передана или пустая строка
     * @throws RoleDoesNotExist роли нет либо она мягко удалена
     */
    public function assign(User $user, ?string $roleName): User
    {
        $roleName = $roleName === null ? '' : trim($roleName);

        if ($roleName === '') {
            throw new UserRoleRequiredException;
        }

        $role = Role::findByName($roleName, Role::GUARD);

        DB::transaction(fn () => $user->syncRoles([$role]));

        return $user->load('roles');
    }
}
