<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Auth\Permission as PermissionName;
use Illuminate\Database\Seeder;

/**
 * Каталог прав доступа из enum `App\Support\Auth\Permission`.
 *
 * Идемпотентно: повторный запуск не создаёт дубликаты и возвращает
 * мягко удалённое право при необходимости (`findOrCreate`).
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value, Role::GUARD);
        }
    }
}
