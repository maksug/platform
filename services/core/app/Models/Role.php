<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Роль приложения. Расширяется данными: количество ролей ограничено
 * только содержимым таблицы `roles`, код менять не требуется.
 */
class Role extends SpatieRole
{
    use SoftDeletes;

    /**
     * Роль, которую получает пользователь, создаваемый без явного выбора
     * роли (фейкторы, сиды). Набор ролей остаётся расширяемым данными.
     */
    public const DEFAULT_ROLE = 'user';

    /**
     * Guard, к которому относятся роли приложения. Sanctum добавляет свой
     * guard во время запроса и переключает `auth.defaults.guard`, поэтому
     * guard ролей задаётся явно, а не читается из конфига в рантайме.
     */
    public const GUARD = 'web';
}
