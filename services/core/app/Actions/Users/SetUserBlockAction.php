<?php

namespace App\Actions\Users;

use App\Exceptions\SelfBlockException;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\TokenService;
use App\Services\Users\UserService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: блокировка / разблокировка учётной записи.
 *
 * Блокировка — не только запись в БД: она завершает активные сессии
 * пользователя, отзывая все его токены Sanctum. Иначе токен, выданный до
 * блокировки, продолжил бы работать, и блокировка была бы формальной.
 *
 * Разблокировка токены не возвращает: вход заново проходит через
 * `POST /api/v1/auth/token`.
 */
final class SetUserBlockAction extends Action
{
    public function __construct(
        private readonly UserService $users,
        private readonly TokenService $tokens,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  User  $actor  кто выполняет действие (нужен для запрета самоблокировки)
     */
    public function handle(User $actor, User $user, bool $blocked): User
    {
        // Заблокировать себя — лишить доступа без возможности всё вернуть.
        if ($blocked && $actor->is($user)) {
            throw new SelfBlockException;
        }

        $wasBlocked = $user->isBlocked();

        $user = $this->users->setBlocked($user, $blocked);

        if ($blocked) {
            $this->tokens->revokeAll($user);
        }

        $this->audit->log(
            $blocked ? AuditAction::UserBlocked : AuditAction::UserUnblocked,
            $user,
            ['from' => $wasBlocked, 'to' => $blocked],
        );

        return $user;
    }
}
