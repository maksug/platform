<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\MenuItemController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Версия — в пути (/api/v1/...). Ломающие изменения выпускаются только
| новой major-версией, контракт — contracts/openapi.yaml.
|
*/

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/token', [AuthTokenController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('api.v1.auth.token.store');

    // Дерево меню: публичный маршрут без auth:sanctum. Гость видит только
    // пункты requires_auth = false; с валидным токеном меню фильтруется
    // по правам пользователя (см. MenuController).
    Route::get('/menu', [MenuController::class, 'show'])
        ->name('api.v1.menu.show');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::delete('/auth/token', [AuthTokenController::class, 'destroy'])
            ->name('api.v1.auth.token.destroy');

        Route::get('/me', [MeController::class, 'show'])
            ->name('api.v1.me');

        // Пользователи: каждое действие закрыто своим правом из каталога
        // App\Support\Auth\Permission (а не ролью admin напрямую).
        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('api.v1.users.index');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('api.v1.users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])
            ->middleware('permission:users.view')
            ->name('api.v1.users.show');
        Route::put('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.update')
            ->name('api.v1.users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('api.v1.users.destroy');

        // Одна роль на пользователя: PUT заменяет текущую роль.
        // Назначение роли — управление ролями.
        Route::put('/users/{user}/role', [UserController::class, 'assignRole'])
            ->middleware('permission:roles.manage')
            ->name('api.v1.users.role.update');

        // Блокировка / разблокировка учётной записи.
        Route::put('/users/{user}/block', [UserController::class, 'block'])
            ->middleware('permission:users.block')
            ->name('api.v1.users.block.update');

        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.view')
            ->name('api.v1.roles.index');
        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.manage')
            ->name('api.v1.roles.store');
        Route::get('/roles/{role}', [RoleController::class, 'show'])
            ->middleware('permission:roles.view')
            ->name('api.v1.roles.show');
        Route::put('/roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.manage')
            ->name('api.v1.roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.manage')
            ->name('api.v1.roles.destroy');

        // Права: каталог прав и матрица «роль × права».
        Route::get('/permissions', [PermissionController::class, 'index'])
            ->middleware('permission:roles.view')
            ->name('api.v1.permissions.index');
        Route::get('/roles/{role}/permissions', [RoleController::class, 'permissions'])
            ->middleware('permission:roles.view')
            ->name('api.v1.roles.permissions.show');
        Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])
            ->middleware('permission:roles.manage')
            ->name('api.v1.roles.permissions.update');

        // Пункты меню: редактирование через админку.
        Route::get('/menu-items', [MenuItemController::class, 'index'])
            ->middleware('permission:menu.manage')
            ->name('api.v1.menu-items.index');
        Route::post('/menu-items', [MenuItemController::class, 'store'])
            ->middleware('permission:menu.manage')
            ->name('api.v1.menu-items.store');
        Route::put('/menu-items/{menuItem}', [MenuItemController::class, 'update'])
            ->middleware('permission:menu.manage')
            ->name('api.v1.menu-items.update');
        Route::delete('/menu-items/{menuItem}', [MenuItemController::class, 'destroy'])
            ->middleware('permission:menu.manage')
            ->name('api.v1.menu-items.destroy');

        // Журнал действий: только чтение и только по праву.
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit.view')
            ->name('api.v1.audit-logs.index');
    });
});
