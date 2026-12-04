<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Базовые роли приложения.
 *
 * Количество ролей расширяемое: новая роль — строка в self::ROLES (или запись
 * в таблице `roles`). Код от конкретного набора ролей не зависит: проверки
 * идут по имени роли (`role:admin`, `$user->hasRole('...')`).
 *
 * Анонимный доступ ролью не является: это маршруты без middleware `auth:sanctum`,
 * отдельная запись в БД для «гостя» не нужна.
 */
class RoleSeeder extends Seeder
{
    /**
     * Роли, существующие в приложении по умолчанию.
     *
     * @var list<string>
     */
    public const ROLES = [
        'user',
        'admin',
    ];

    public function run(): void
    {
        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, Role::GUARD);
        }
    }
}
