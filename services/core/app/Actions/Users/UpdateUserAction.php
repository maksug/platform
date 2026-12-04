<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Users\UserService;
use App\Support\Actions\Action;

/**
 * Сценарий: обновление пользователя.
 */
final class UpdateUserAction extends Action
{
    public function __construct(private readonly UserService $users) {}

    /**
     * @param  array{name?: string, email?: string, password?: string}  $attributes
     */
    public function handle(User $user, array $attributes): void
    {
        $this->users->update($user, $attributes);
    }
}
