<?php

use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\RoleInUseException;
use App\Exceptions\UserRoleRequiredException;
use App\Http\Middleware\RequestId;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API-only: страницы входа нет. Без этого Laravel на неаутентифицированный
        // запрос без `Accept: application/json` пытается строить route('login')
        // и падает с 500 вместо честного 401.
        $middleware->redirectGuestsTo(fn (): ?string => null);

        // Идентификатор запроса нужен всем API-маршрутам (журнал аудита,
        // сопоставление с логами), поэтому ставим его первым в группе —
        // до auth:sanctum.
        $middleware->api(prepend: [RequestId::class]);

        // Алиасы ролей spatie/laravel-permission. Пакет их не регистрирует:
        // макросы Route::role() подставляют строку 'role:...', которая
        // резолвится через эти алиасы.
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Доменные исключения -> HTTP-ответ. Инкапсуляция: сервисы бросают
        // предметные ошибки, а не PrepareMessage; транспорт решает код.
        $exceptions->render(function (InvalidCredentialsException $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['email' => [$e->getMessage()]],
            ], 422);
        });

        // Одна обязательная роль: пустая роль и исчезнувшая роль — ошибка
        // валидации поля `role`, а не 500.
        $exceptions->render(function (UserRoleRequiredException $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['role' => [$e->getMessage()]],
            ], 422);
        });

        $exceptions->render(function (RoleDoesNotExist $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['role' => [$e->getMessage()]],
            ], 422);
        });

        // Удаление роли, назначенной пользователям, оставило бы их без роли.
        $exceptions->render(function (RoleInUseException $e, Request $request) {
            return response()->json(['message' => $e->getMessage()], 409);
        });
    })->create();
