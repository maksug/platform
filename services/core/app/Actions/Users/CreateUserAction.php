<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Users\UserService;
use App\Support\Actions\Action;
use Illuminate\Support\Arr;

/**
 * Сценарий: создание пользователя.
 *
 * Роль обязательна и входит в атрибуты сценария: пользователь без роли
 * не создаётся.
 */
final class CreateUserAction extends Action
{
    public function __construct(private readonly UserService $users) {}

    /**
     * @param  array{name: string, email: string, password: string, role: string}  $attributes
     */
    public function handle(array $attributes): User
    {
        return $this->users->create(
            Arr::except($attributes, 'role'),
            $attributes['role'],
        );
    }
}
