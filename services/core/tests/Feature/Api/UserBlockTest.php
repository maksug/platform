<?php

use App\Models\AuditLog;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| PUT /api/v1/users/{user}/block — блокировка / разблокировка
|--------------------------------------------------------------------------
|
| Только админ. Блокировка завершает активные сессии (отзывает все токены
| Sanctum) и запрещает вход; разблокировка возвращает возможность войти,
| но старые токены не восстанавливает. Действие попадает в журнал аудита.
|
*/

it('requires authentication', function () {
    $user = User::factory()->create();

    $this->putJson("/api/v1/users/{$user->id}/block", ['blocked' => true])
        ->assertUnauthorized();
});

it('forbids non-admin users', function () {
    $user = User::factory()->create();
    $notAdmin = User::factory()->role('user')->create();

    $this->withToken($notAdmin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/block", ['blocked' => true])
        ->assertForbidden();

    expect($user->fresh()?->isBlocked())->toBeFalse();
});

it('blocks a user', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/block", ['blocked' => true])
        ->assertOk()
        ->assertJsonPath('data.blocked', true);

    expect($user->fresh()?->isBlocked())->toBeTrue();

    // Журнал фиксирует переход состояния, а не только итог.
    $log = AuditLog::query()
        ->where('action', 'user.blocked')
        ->where('subject_id', $user->id)
        ->sole();

    expect($log->causer_id)->toBe($admin->id)
        ->and($log->properties)->toEqual(['from' => false, 'to' => true]);
});

it('revokes all user tokens on block', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/block", ['blocked' => true])
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);

    // В тестах приложение переиспользуется между запросами, и guard кеширует
    // пользователя. Сбрасываем его, чтобы проверить именно отозванный токен.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();
});

it('forbids a blocked user to log in', function () {
    $user = User::factory()->create(['password' => 'secret-password']);
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/block", ['blocked' => true])
        ->assertOk();

    $this->flushHeaders()
        ->withHeader('Accept-Language', 'ru')
        ->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Учётная запись заблокирована.');
});

it('unblocks a user and allows logging in again', function () {
    $user = User::factory()->create(['password' => 'secret-password']);
    $oldToken = $user->createToken('test')->plainTextToken;
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/block", ['blocked' => true])
        ->assertOk();

    $this->withToken($admin->createToken('second')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/block", ['blocked' => false])
        ->assertOk()
        ->assertJsonPath('data.blocked', false);

    expect($user->fresh()?->isBlocked())->toBeFalse();

    $log = AuditLog::query()
        ->where('action', 'user.unblocked')
        ->where('subject_id', $user->id)
        ->sole();

    expect($log->properties)->toEqual(['from' => true, 'to' => false]);

    // Разблокировка не возвращает токены, выданные до блокировки.
    expect($user->tokens()->count())->toBe(0);

    $this->app['auth']->forgetGuards();

    $this->withToken($oldToken)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();

    // Вход снова работает.
    $this->flushHeaders()
        ->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])
        ->assertCreated();
});

it('rejects blocking yourself', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$admin->id}/block", ['blocked' => true])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('blocked');

    expect($admin->fresh()?->isBlocked())->toBeFalse();
});

it('requires the blocked flag', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/block", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('blocked');
});

it('returns 404 for an unknown user', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson('/api/v1/users/999999/block', ['blocked' => true])
        ->assertNotFound();
});
