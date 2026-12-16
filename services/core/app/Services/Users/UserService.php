<?php

namespace App\Services\Users;

use App\Exceptions\UserRoleRequiredException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

class UserService
{
    public function __construct(private readonly UserRoleService $roles) {}

    /**
     * Создаёт пользователя с обязательной ролью. Пароль хешируется кастом модели `hashed`.
     *
     * @param  array<string, mixed>  $attributes  без ключа `role`
     * @param  string  $role  имя роли из таблицы `roles` (обязательно)
     *
     * @throws UserRoleRequiredException если роль пустая
     * @throws RoleDoesNotExist если роли нет (в т.ч. мягко удалённой)
     */
    public function create(array $attributes, string $role): User
    {
        return DB::transaction(function () use ($attributes, $role): User {
            $user = User::query()->create($attributes);

            return $this->roles->assign($user, $role);
        });
    }

    /**
     * Обновляет данные пользователя. Пароль хешируется кастом модели `hashed`.
     *
     * @param  array<string, mixed>  $attributes  без ключа `role`
     */
    public function update(User $user, array $attributes): void
    {
        // `nullable` в форме означает «не менять пароль», а не «сделать пустым».
        if (array_key_exists('password', $attributes) && $attributes['password'] === null) {
            unset($attributes['password']);
        }

        $user->update($attributes);
    }

    /**
     * Мягко удаляет пользователя.
     */
    public function delete(User $user): void
    {
        $user->delete();
    }

    /**
     * Блокирует или разблокирует учётную запись.
     *
     * Состояние — одно поле `blocked_at`: блокировка ставит момент времени,
     * разблокировка очищает его. Отдельного флага нет, чтобы состояние и
     * момент блокировки не разъезжались.
     */
    public function setBlocked(User $user, bool $blocked): User
    {
        $user->blocked_at = $blocked ? now() : null;
        $user->save();

        return $user;
    }
}
