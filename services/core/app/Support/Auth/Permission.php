<?php

declare(strict_types=1);

namespace App\Support\Auth;

/**
 * Каталог прав доступа (spatie/laravel-permission).
 *
 * Права — часть кода: именно они проверяются в middleware, `can()` и
 * фильтрации меню. Набор прав расширяется добавлением case сюда;
 * сидер синхронизирует каталог с таблицей `permissions`.
 *
 * Назначение прав ролям — данные (таблица `role_has_permissions`,
 * редактируется через админку), поэтому новая роль не требует правок кода.
 */
enum Permission: string
{
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersDelete = 'users.delete';
    case UsersBlock = 'users.block';

    case RolesView = 'roles.view';
    case RolesManage = 'roles.manage';

    case AuditView = 'audit.view';

    case MenuManage = 'menu.manage';

    case HelpManage = 'help.manage';

    /**
     * Все имена прав — для сидера, валидации и фильтров.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            self::cases(),
        );
    }
}
