<?php

use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\MenuItemCycleException;
use App\Exceptions\MenuItemHasChildrenException;
use App\Exceptions\RoleInUseException;
use App\Exceptions\SelfBlockException;
use App\Exceptions\UserBlockedException;
use App\Exceptions\UserRoleRequiredException;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Exceptions\UnauthorizedException;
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
        // до auth:sanctum. Следом — выбор языка ответа по Accept-Language.
        $middleware->api(prepend: [RequestId::class, SetLocale::class]);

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
        // Исключения несут ключ перевода (translationKey()), язык ответа
        // уже выбран middleware SetLocale по Accept-Language.
        $exceptions->render(function (InvalidCredentialsException $e, Request $request) {
            $message = __($e->translationKey());

            return response()->json([
                'message' => $message,
                'errors' => ['email' => [$message]],
            ], 422);
        });

        // Одна обязательная роль: пустая роль и исчезнувшая роль — ошибка
        // валидации поля `role`, а не 500.
        $exceptions->render(function (UserRoleRequiredException $e, Request $request) {
            $message = __($e->translationKey());

            return response()->json([
                'message' => $message,
                'errors' => ['role' => [$message]],
            ], 422);
        });

        $exceptions->render(function (RoleDoesNotExist $e, Request $request) {
            $message = __('api.role.not_found');

            return response()->json([
                'message' => $message,
                'errors' => ['role' => [$message]],
            ], 422);
        });

        // Удаление роли, назначенной пользователям, оставило бы их без роли.
        $exceptions->render(function (RoleInUseException $e, Request $request) {
            return response()->json(['message' => __($e->translationKey())], 409);
        });

        // Самоблокировка лишила бы админа доступа: ошибка запроса, а не сервера.
        $exceptions->render(function (SelfBlockException $e, Request $request) {
            $message = __($e->translationKey());

            return response()->json([
                'message' => $message,
                'errors' => ['blocked' => [$message]],
            ], 422);
        });

        // Заблокированная учётка не проходит вход даже с верным паролем.
        $exceptions->render(function (UserBlockedException $e, Request $request) {
            return response()->json(['message' => __($e->translationKey())], 403);
        });

        // Пункт меню с дочерними нельзя удалить: поддерево повисло бы без родителя.
        $exceptions->render(function (MenuItemHasChildrenException $e, Request $request) {
            return response()->json(['message' => __($e->translationKey())], 409);
        });

        // Родитель — потомок пункта: в дереве меню появился бы цикл.
        $exceptions->render(function (MenuItemCycleException $e, Request $request) {
            $message = __($e->translationKey());

            return response()->json([
                'message' => $message,
                'errors' => ['parent_id' => [$message]],
            ], 422);
        });

        // 401 и 403 приходят от фреймворка и spatie на английском: отдаём
        // их на языке запроса, сохраняя тело {message}.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json(['message' => __('api.auth.unauthenticated')], 401);
        });

        $exceptions->render(function (UnauthorizedException $e, Request $request) {
            return response()->json(['message' => __('api.auth.forbidden')], 403);
        });
    })->create();
