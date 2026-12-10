<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit\AuditAction;

/*
|--------------------------------------------------------------------------
| GET /api/v1/audit-logs — журнал действий
|--------------------------------------------------------------------------
|
| Только чтение и только для роли admin. Фильтры: кто, над чем, что, период.
|
*/

it('requires authentication', function () {
    $this->getJson('/api/v1/audit-logs')
        ->assertUnauthorized();
});

it('forbids non-admin users', function () {
    $user = User::factory()->role('user')->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/audit-logs')
        ->assertForbidden();
});

it('returns paginated journal for admin', function () {
    $admin = User::factory()->role('admin')->create();

    AuditLog::create([
        'action' => AuditAction::RoleCreated->value,
        'causer_id' => $admin->id,
        'causer_role' => 'admin',
        'subject_type' => Role::class,
        'subject_id' => 1,
        'properties' => ['name' => 'moderator'],
        'occurred_at' => now(),
    ]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/audit-logs')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure([
            'data' => [[
                'id', 'action', 'causer_id', 'causer_role', 'subject_type', 'subject_id',
                'properties', 'route', 'ip', 'user_agent', 'request_id', 'status_code', 'occurred_at',
            ]],
            'links',
            'meta' => ['current_page', 'per_page', 'total'],
        ])
        // Наружу отдаётся алиас, а не FQCN модели.
        ->assertJsonPath('data.0.subject_type', 'role')
        ->assertJsonPath('data.0.action', 'role.created');
});

it('filters by causer', function () {
    $admin = User::factory()->role('admin')->create();
    $other = User::factory()->role('admin')->create();

    foreach ([$admin, $other] as $causer) {
        AuditLog::create([
            'action' => AuditAction::UserCreated->value,
            'causer_id' => $causer->id,
            'causer_role' => 'admin',
            'occurred_at' => now(),
        ]);
    }

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson("/api/v1/audit-logs?causer_id={$other->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.causer_id', $other->id);
});

it('filters by subject and subject id', function () {
    $admin = User::factory()->role('admin')->create();
    $user = User::factory()->create();

    AuditLog::create([
        'action' => AuditAction::UserCreated->value,
        'subject_type' => User::class,
        'subject_id' => $user->id,
        'occurred_at' => now(),
    ]);
    AuditLog::create([
        'action' => AuditAction::RoleCreated->value,
        'subject_type' => Role::class,
        'subject_id' => 1,
        'occurred_at' => now(),
    ]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson("/api/v1/audit-logs?subject=user&subject_id={$user->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.subject_type', 'user')
        ->assertJsonPath('data.0.subject_id', $user->id);
});

it('filters by action and period', function () {
    $admin = User::factory()->role('admin')->create();

    AuditLog::create([
        'action' => AuditAction::UserCreated->value,
        'occurred_at' => now()->subDays(10),
    ]);
    AuditLog::create([
        'action' => AuditAction::UserDeleted->value,
        'occurred_at' => now(),
    ]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/audit-logs?action=user.deleted&from='.now()->subDay()->toDateString())
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.action', 'user.deleted');
});

it('rejects unknown subject or action filter', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/audit-logs?subject=unknown')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('subject');

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/audit-logs?action=nope.nope')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('action');
});

it('orders newest first', function () {
    $admin = User::factory()->role('admin')->create();

    AuditLog::create([
        'action' => AuditAction::UserCreated->value,
        'occurred_at' => now()->subHour(),
    ]);
    AuditLog::create([
        'action' => AuditAction::UserDeleted->value,
        'occurred_at' => now(),
    ]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/audit-logs')
        ->assertOk()
        ->assertJsonPath('data.0.action', 'user.deleted')
        ->assertJsonPath('data.1.action', 'user.created');
});
