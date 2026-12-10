<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Users\UserRoleService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: назначение роли пользователю.
 *
 * Роль одна, поэтому назначение всегда заменяет текущую роль.
 */
final class AssignRoleAction extends Action
{
    public function __construct(
        private readonly UserRoleService $roles,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{role: string}  $attributes
     */
    public function handle(User $user, array $attributes): User
    {
        $previous = $user->getRoleNames()->first();

        $user = $this->roles->assign($user, $attributes['role']);

        $this->audit->log(AuditAction::UserRoleAssigned, $user, [
            'from' => $previous,
            'to' => $attributes['role'],
        ]);

        return $user;
    }
}
