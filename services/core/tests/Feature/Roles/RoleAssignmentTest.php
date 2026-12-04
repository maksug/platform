<?php

use App\Exceptions\UserRoleRequiredException;
use App\Models\Role;
use App\Models\User;
use App\Services\Users\UserRoleService;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

/*
|--------------------------------------------------------------------------
| Роли: один пользователь — одна роль, роль обязательна
|--------------------------------------------------------------------------
|
| Роли управляются через spatie/laravel-permission. Количество ролей
| расширяется данными (таблица `roles`), без изменения кода. При этом
| у пользователя ровно одна роль: инвариант держат сервисный слой и
| частичный уникальный индекс в `model_has_roles`.
| Анонимный доступ — не роль, а отсутствие auth:sanctum.
|
*/

it('creates a user with the default role', function () {
    $user = User::factory()->create();

    expect($user->roles->pluck('name')->all())->toBe([Role::DEFAULT_ROLE]);
});

it('creates a user with the role passed to the factory state', function () {
    $user = User::factory()->role('admin')->create();

    expect($user->roles->pluck('name')->all())->toBe(['admin']);
});

it('seeds baseline roles from RoleSeeder', function () {
    $this->seed(RoleSeeder::class);

    foreach (RoleSeeder::ROLES as $name) {
        expect(Role::query()->where('name', $name)->where('guard_name', 'web')->exists())->toBeTrue();
    }
});

it('replaces the current role instead of adding a second one', function () {
    $this->seed(RoleSeeder::class);

    $user = User::factory()->create();

    app(UserRoleService::class)->assign($user, 'admin');

    expect($user->fresh()?->roles->pluck('name')->all())->toBe(['admin'])
        ->and($user->fresh()?->hasRole('user'))->toBeFalse();
});

it('refuses to leave a user without a role', function () {
    $user = User::factory()->create();

    app(UserRoleService::class)->assign($user, '  ');
})->throws(UserRoleRequiredException::class);

it('rejects assigning a non-existent role', function () {
    $user = User::factory()->create();

    app(UserRoleService::class)->assign($user, 'nonexistent-role');
})->throws(RoleDoesNotExist::class);

it('blocks a second role for the same user at the database level', function () {
    $user = User::factory()->create();
    $admin = Role::findOrCreate('admin', 'web');

    $user->assignRole($admin);
})->throws(UniqueConstraintViolationException::class);

it('allows creating a new role without code changes', function () {
    $role = Role::findOrCreate('moderator', 'web');
    $user = User::factory()->role('moderator')->create();

    expect($user->hasRole('moderator'))->toBeTrue()
        ->and(Role::query()->where('name', 'moderator')->count())->toBe(1)
        ->and($role->is($user->roles->first()))->toBeTrue();
});

it('does not block a new role after soft deleting the old one with the same name', function () {
    $this->seed(RoleSeeder::class);

    $role = Role::findByName('admin', 'web');
    $role->delete();

    $recreated = Role::findOrCreate('admin', 'web');

    expect($recreated->id)->not->toBe($role->id)
        ->and($recreated->trashed())->toBeFalse();
});

it('allows a route protected by role middleware for a user with that role', function () {
    $user = User::factory()->role('admin')->create();

    Route::middleware(['auth:sanctum', 'role:admin'])->get('/_test/admin-only', fn () => response()->json(['ok' => true]));

    $this->actingAs($user, 'sanctum')
        ->getJson('/_test/admin-only')
        ->assertOk()
        ->assertJsonPath('ok', true);
});

it('rejects a route protected by role middleware for a user without that role', function () {
    $user = User::factory()->role('user')->create();

    Route::middleware(['auth:sanctum', 'role:admin'])->get('/_test/admin-only-forbidden', fn () => response()->json(['ok' => true]));

    $this->actingAs($user, 'sanctum')
        ->getJson('/_test/admin-only-forbidden')
        ->assertForbidden();
});
