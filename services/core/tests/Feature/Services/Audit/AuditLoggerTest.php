<?php

declare(strict_types=1);

use App\Data\AuditContextData;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Audit\AuditAction;

/*
|--------------------------------------------------------------------------
| AuditLogger — единственная точка записи в журнал
|--------------------------------------------------------------------------
|
| Контекст запроса подменяется через контейнер: сервис не знает про HTTP
| и получает готовый DTO. Kafka выключена — проверяем только запись в БД.
|
*/

beforeEach(function (): void {
    config(['kafka.enabled' => false]);
});

function bindAuditContext(?int $causerId = null, ?string $role = null): void
{
    app()->instance(AuditContextData::class, new AuditContextData(
        causerId: $causerId,
        causerRole: $role,
        route: 'api.v1.users.role.update',
        ip: '10.0.0.5',
        userAgent: 'Pest',
        requestId: '11111111-1111-4111-8111-111111111111',
    ));
}

it('writes a full record with request context', function () {
    $admin = User::factory()->role('admin')->create();
    $user = User::factory()->create();

    bindAuditContext($admin->id, 'admin');

    $log = app(AuditLogger::class)->log(
        AuditAction::UserRoleAssigned,
        $user,
        ['from' => 'user', 'to' => 'admin'],
    );

    expect($log->exists)->toBeTrue()
        ->and($log->action)->toBe('user.role.assigned')
        ->and($log->causer_id)->toBe($admin->id)
        ->and($log->causer_role)->toBe('admin')
        ->and($log->subject_type)->toBe(User::class)
        ->and($log->subject_id)->toBe($user->id)
        ->and($log->properties)->toEqual(['from' => 'user', 'to' => 'admin'])
        ->and($log->route)->toBe('api.v1.users.role.update')
        ->and($log->ip)->toBe('10.0.0.5')
        ->and($log->request_id)->toBe('11111111-1111-4111-8111-111111111111')
        ->and($log->occurred_at)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'id' => $log->id,
        'action' => 'user.role.assigned',
        'causer_id' => $admin->id,
    ]);
});

it('drops secrets and unknown keys from properties', function () {
    bindAuditContext();

    $user = User::factory()->create();

    $log = app(AuditLogger::class)->log(AuditAction::UserUpdated, $user, [
        'fields' => ['name', 'password'],
        'password' => 'super-secret',
        'token' => '1|abc',
        'nested' => ['a' => 'b'],
        'from' => 'user',
    ]);

    // jsonb не сохраняет порядок ключей — сравниваем по значению.
    expect($log->properties)->toEqual(['fields' => ['name', 'password'], 'from' => 'user'])
        ->and($log->properties)->not->toHaveKey('password')
        ->and($log->properties)->not->toHaveKey('token')
        ->and($log->properties)->not->toHaveKey('nested');
});

it('stores null properties when there is no context', function () {
    bindAuditContext();

    $role = Role::findOrCreate('auditor', Role::GUARD);

    $log = app(AuditLogger::class)->log(AuditAction::RoleCreated, $role);

    expect($log->properties)->toBeNull();
});

it('takes causer from the context when it is not passed explicitly', function () {
    $admin = User::factory()->role('admin')->create();

    bindAuditContext($admin->id, 'admin');

    $log = app(AuditLogger::class)->log(AuditAction::UserAuthenticated, null);

    expect($log->causer_id)->toBe($admin->id)
        ->and($log->causer_role)->toBe('admin')
        ->and($log->subject_type)->toBeNull();
});

it('prefers the explicitly passed causer over the context', function () {
    $contextUser = User::factory()->role('admin')->create();
    $causer = User::factory()->role('user')->create();

    bindAuditContext($contextUser->id, 'admin');

    $log = app(AuditLogger::class)->log(AuditAction::UserAuthenticated, $causer, [], $causer);

    expect($log->causer_id)->toBe($causer->id)
        ->and($log->causer_role)->toBe('user');
});

it('keeps the journal immutable: no soft deletes column', function () {
    expect((new AuditLog)->getFillable())
        ->toContain('action')
        ->not->toContain('deleted_at');
});
