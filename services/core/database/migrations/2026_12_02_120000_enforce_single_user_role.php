<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Инвариант «один пользователь — одна роль» на уровне схемы.
 *
 * spatie/laravel-permission хранит роли в pivot `model_has_roles` и по
 * умолчанию допускает у модели сколько угодно ролей. Для пользователей
 * правило ужесточается частичным уникальным индексом по (model_type, model_id):
 * не больше одной строки с ролью. Другие модели (если получат роли) останутся
 * с множественным назначением.
 *
 * Обязательность роли на уровне БД не выражается — отсутствующую строку в
 * pivot нельзя сделать NOT NULL. Её держит приложение:
 * App\Services\Users\UserRoleService назначает роль в момент создания
 * пользователя и не позволяет оставить пользователя без роли.
 */
return new class extends Migration
{
    private const INDEX = 'model_has_roles_single_role_per_user_unique';

    public function up(): void
    {
        /** @var string $pivot */
        $pivot = config('permission.table_names.model_has_roles');
        $userType = str_replace("'", "''", User::class);

        // Данные могли накопиться до появления правила: оставляем пользователю
        // первую назначенную роль, остальные снимаем.
        DB::statement(
            "delete from {$pivot} a using {$pivot} b".
            ' where a.model_type = b.model_type and a.model_id = b.model_id'.
            " and a.role_id > b.role_id and a.model_type = '{$userType}'"
        );

        // Пользователи, созданные до появления правила, могли остаться без
        // роли. Выдаём им роль по умолчанию, если она есть в таблице.
        DB::statement(
            "insert into {$pivot} (role_id, model_type, model_id)".
            " select r.id, '{$userType}', u.id from users u".
            ' cross join roles r'.
            " where r.name = 'user' and r.deleted_at is null".
            " and not exists (select 1 from {$pivot} m".
            " where m.model_type = '{$userType}' and m.model_id = u.id)"
        );

        DB::statement(
            'create unique index '.self::INDEX.
            " on {$pivot} (model_type, model_id)".
            " where model_type = '{$userType}'"
        );
    }

    public function down(): void
    {
        DB::statement('drop index if exists '.self::INDEX);
    }
};
