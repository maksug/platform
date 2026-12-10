<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Users\UserService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;
use Illuminate\Support\Arr;

/**
 * Сценарий: создание пользователя.
 *
 * Роль обязательна и входит в атрибуты сценария: пользователь без роли
 * не создаётся.
 */
final class CreateUserAction extends Action
{
    public function __construct(
        private readonly UserService $users,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string, role: string}  $attributes
     */
    public function handle(array $attributes): User
    {
        $user = $this->users->create(
            Arr::except($attributes, 'role'),
            $attributes['role'],
        );

        $this->audit->log(AuditAction::UserCreated, $user, [
            'role' => $attributes['role'],
        ]);

        return $user;
    }
}
