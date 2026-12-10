<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| POST /api/v1/roles, PUT /api/v1/roles/{role} — журнал действий
|--------------------------------------------------------------------------
*/

it('logs role creation', function () {
    $admin = User::factory()->role('admin')->create();

    $response = $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/roles', ['name' => 'auditor'])
        ->assertCreated();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.created',
        'causer_id' => $admin->id,
        'causer_role' => 'admin',
        'subject_id' => $response->json('data.id'),
    ]);
});

it('logs a role rename with the previous name', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findOrCreate('moderator', Role::GUARD);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/roles/{$role->id}", ['name' => 'moderator-v2'])
        ->assertOk();

    $log = AuditLog::query()->where('action', 'role.updated')->sole();

    expect($log->properties)->toEqual(['from' => 'moderator', 'to' => 'moderator-v2']);
});

/*
|--------------------------------------------------------------------------
| DELETE /api/v1/roles/{role} — удаление роли
|--------------------------------------------------------------------------
|
| Роль у пользователя обязательна, поэтому роль, назначенную хотя бы одному
| пользователю, удалить нельзя: иначе он остался бы без роли.
|
*/

it('refuses to delete a role assigned to users', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findByName('admin', Role::GUARD);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/roles/{$role->id}")
        ->assertStatus(409);

    expect($role->fresh()?->trashed())->toBeFalse()
        ->and($admin->fresh()?->hasRole('admin'))->toBeTrue();
});

it('deletes an unused role', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findOrCreate('moderator', Role::GUARD);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/roles/{$role->id}")
        ->assertNoContent();

    expect($role->fresh()?->trashed())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.deleted',
        'causer_id' => $admin->id,
        'subject_id' => $role->id,
    ]);
});

it('does not write to the journal when the role is in use', function () {
    $admin = User::factory()->role('admin')->create();
    $role = Role::findByName('admin', Role::GUARD);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/roles/{$role->id}")
        ->assertStatus(409);

    $this->assertDatabaseMissing('audit_logs', ['action' => 'role.deleted']);
});
