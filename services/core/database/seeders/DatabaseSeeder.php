<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Users\UserRoleService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Dev-администратор: учётка для локального входа в API. */
    public const ADMIN_EMAIL = 'admin@example.com';

    /** Пароль только для локальной разработки (`.env` сюда не смотрит). */
    public const ADMIN_PASSWORD = 'password';

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(MenuItemSeeder::class);
        $this->call(HelpArticleSeeder::class);

        $this->seedAdmin();
    }

    /**
     * Dev-администратор с ролью `admin`.
     *
     * Идемпотентно: повторный запуск не создаёт дубликат и не сбрасывает
     * пароль, но возвращает роль `admin` — с него удобно управлять остальными
     * пользователями через API.
     */
    private function seedAdmin(): void
    {
        $admin = User::withTrashed()->firstOrNew(['email' => self::ADMIN_EMAIL]);

        // email_verified_at не в #[Fillable]: заполняем напрямую.
        $admin->name = 'Site Administrator';
        $admin->email_verified_at = now();

        if (! $admin->exists) {
            $admin->password = self::ADMIN_PASSWORD;
        }

        if ($admin->trashed()) {
            $admin->restore();
        }

        $admin->save();

        // У пользователя ровно одна роль: назначение всегда замена.
        app(UserRoleService::class)->assign($admin, 'admin');
    }
}
