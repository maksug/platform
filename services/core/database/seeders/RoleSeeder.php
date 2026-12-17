<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Support\Auth\Permission;
use Illuminate\Database\Seeder;

/**
 * Базовые роли приложения и их права.
 *
 * Количество ролей расширяемое: новая роль — строка в self::ROLES (или запись
 * в таблице `roles`). Код от конкретного набора ролей не зависит: проверки
 * идут по имени роли (`role:admin`, `$user->hasRole('...')`) и по правам
 * (`permission:users.view`, `$user->can('...')`).
 *
 * Базовый набор прав роли задаётся здесь, дальше он редактируется через
 * админку (`PUT /api/v1/roles/{role}/permissions`). Повторный запуск сидера
 * возвращает ролям базовый набор.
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
        $this->call(PermissionSeeder::class);

        foreach (self::ROLES as $roleName) {
            $role = Role::findOrCreate($roleName, Role::GUARD);
            $role->syncPermissions($this->permissionsFor($roleName));
        }
    }

    /**
     * Базовые права роли. `admin` получает весь каталог прав, `user` —
     * обычный пользователь клиента без доступа к админке.
     *
     * @return list<string>
     */
    private function permissionsFor(string $roleName): array
    {
        return match ($roleName) {
            'admin' => Permission::values(),
            default => [],
        };
    }
}
