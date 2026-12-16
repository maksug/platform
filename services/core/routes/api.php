<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\MeController;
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

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::delete('/auth/token', [AuthTokenController::class, 'destroy'])
            ->name('api.v1.auth.token.destroy');

        Route::get('/me', [MeController::class, 'show'])
            ->name('api.v1.me');

        Route::apiResource('/users', UserController::class)->except(['edit', 'create']);

        // Одна роль на пользователя: PUT заменяет текущую роль.
        Route::put('/users/{user}/role', [UserController::class, 'assignRole'])
            ->name('api.v1.users.role.update');

        // Блокировка / разблокировка учётной записи: только админ.
        Route::middleware('role:admin')
            ->put('/users/{user}/block', [UserController::class, 'block'])
            ->name('api.v1.users.block.update');

        Route::apiResource('/roles', RoleController::class)->except(['edit', 'create']);

        // Журнал действий: только чтение и только для админа.
        Route::middleware('role:admin')->group(function (): void {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])
                ->name('api.v1.audit-logs.index');
        });
    });
});
