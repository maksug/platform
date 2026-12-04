<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Users\UserRoleService;
use App\Support\Actions\Action;

/**
 * Сценарий: назначение роли пользователю.
 *
 * Роль одна, поэтому назначение всегда заменяет текущую роль.
 */
final class AssignRoleAction extends Action
{
    public function __construct(private readonly UserRoleService $roles) {}

    /**
     * @param  array{role: string}  $attributes
     */
    public function handle(User $user, array $attributes): User
    {
        return $this->roles->assign($user, $attributes['role']);
    }
}
