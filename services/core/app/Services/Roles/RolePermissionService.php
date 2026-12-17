<?php

declare(strict_types=1);

namespace App\Services\Roles;

use App\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Бизнес-правило синхронизации прав роли.
 *
 * Набор прав роли — данные (таблица `role_has_permissions`), но каждое
 * право должно существовать в каталоге enum `App\Support\Auth\Permission`
 * (валидация запроса). После изменения набора сбрасывается кэш spatie:
 * иначе middleware `permission:*` и `can()` в том же процессе/воркере
 * продолжат видеть старые права.
 */
class RolePermissionService
{
    public function __construct(private readonly PermissionRegistrar $registrar) {}

    /**
     * Заменяет набор прав роли целиком (как `syncPermissions`).
     *
     * @param  list<string>  $permissions
     * @return list<string> актуальные имена прав роли
     */
    public function sync(Role $role, array $permissions): array
    {
        $role->syncPermissions($permissions);

        $this->registrar->forgetCachedPermissions();

        return $this->names($role);
    }

    /**
     * @return list<string>
     */
    public function names(Role $role): array
    {
        /** @var list<string> $names */
        $names = $role->permissions()
            ->pluck('name')
            ->sort()
            ->values()
            ->all();

        return $names;
    }
}
