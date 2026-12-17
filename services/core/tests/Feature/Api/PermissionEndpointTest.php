<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\Auth\Permission;

/*
|--------------------------------------------------------------------------
| GET /api/v1/permissions — каталог прав
| GET/PUT /api/v1/roles/{role}/permissions — матрица «роль × права»
|--------------------------------------------------------------------------
|
| Каталог прав — из enum App\Support\Auth\Permission. Права роли — данные,
| меняются через PUT; после изменения сбрасывается кэш spatie.
|
*/

it('requires authentication for the permission catalog', function () {
    $this->getJson('/api/v1/permissions')
        ->assertUnauthorized();
});

it('forbids a user without roles.view', function () {
    $user = User::factory()->role('user')->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/permissions')
        ->assertForbidden();
});

it('returns the permission catalog for admin', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/permissions')
        ->assertOk()
        ->assertJsonCount(count(Permission::values()), 'data')
        ->assertJsonStructure([
            'data' => [['id', 'name', 'guard_name', 'created_at', 'updated_at']],
        ]);
});

it('returns the permissions of a role', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findByName('admin', Role::GUARD);

    $expected = Permission::values();
    sort($expected);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson("/api/v1/roles/{$role->id}/permissions")
        ->assertOk()
        ->assertJsonPath('data', $expected);
});

it('replaces the permissions of a role and logs the change', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findOrCreate('editor', Role::GUARD);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/roles/{$role->id}/permissions", [
            'permissions' => ['users.view', 'roles.view'],
        ])
        ->assertOk()
        ->assertJsonPath('data', ['roles.view', 'users.view']);

    $log = AuditLog::query()
        ->where('action', 'role.permissions.updated')
        ->sole();

    expect($log->properties)->toEqual([
        'from' => [],
        'to' => ['roles.view', 'users.view'],
    ]);
});

it('rejects an unknown permission', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findOrCreate('editor', Role::GUARD);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/roles/{$role->id}/permissions", [
            'permissions' => ['nope.nope'],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('permissions.0');
});

it('allows clearing all permissions with an empty array', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findOrCreate('editor', Role::GUARD);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/roles/{$role->id}/permissions", [
            'permissions' => [],
        ])
        ->assertOk()
        ->assertJsonPath('data', []);
});

it('requires the permissions field', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findOrCreate('editor', Role::GUARD);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/roles/{$role->id}/permissions", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('permissions');
});

it('applies permission changes without a stale cache', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findOrCreate('editor', Role::GUARD);
    $editor = User::factory()->role('editor')->create();

    // Без прав доступ к списку пользователей закрыт.
    $this->withToken($editor->createToken('test')->plainTextToken)
        ->getJson('/api/v1/users')
        ->assertForbidden();

    // Админ выдаёт право — доступ появляется сразу (кэш spatie сброшен).
    // Guard сбрасываем: в рамках одного теста он кэширует пользователь
    // между запросами (в проде каждый запрос — новый процесс).
    $this->app['auth']->forgetGuards();

    $this->withToken($admin->createToken('admin')->plainTextToken)
        ->putJson("/api/v1/roles/{$role->id}/permissions", [
            'permissions' => ['users.view'],
        ])
        ->assertOk();

    $this->app['auth']->forgetGuards();

    $this->withToken($editor->createToken('users')->plainTextToken)
        ->getJson('/api/v1/users')
        ->assertOk();
});
