<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Users\UserService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: удаление пользователя (soft delete).
 */
final class DeleteUserAction extends Action
{
    public function __construct(
        private readonly UserService $users,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(User $user): void
    {
        $this->users->delete($user);

        $this->audit->log(AuditAction::UserDeleted, $user);
    }
}
