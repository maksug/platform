<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Users\UserService;
use App\Support\Actions\Action;

/**
 * Сценарий: удаление пользователя (soft delete).
 */
final class DeleteUserAction extends Action
{
    public function __construct(private readonly UserService $users) {}

    public function handle(User $user): void
    {
        $this->users->delete($user);
    }
}
