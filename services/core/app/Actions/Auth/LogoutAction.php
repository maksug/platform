<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\TokenService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: отзывает текущий токен Sanctum.
 */
final class LogoutAction extends Action
{
    public function __construct(
        private readonly TokenService $tokens,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(User $user): void
    {
        $this->tokens->revoke($user);

        // causer передаётся явно: после отзыва токена резолв пользователя
        // из запроса уже не гарантирован.
        $this->audit->log(AuditAction::UserLogout, $user, causer: $user);
    }
}
