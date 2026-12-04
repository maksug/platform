<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Право приложения. Право описывает одно действие, роль — набор прав.
 * Права необязательны: проверка роли работает и без них.
 */
class Permission extends SpatiePermission
{
    use SoftDeletes;
}
