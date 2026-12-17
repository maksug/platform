<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/*
|--------------------------------------------------------------------------
| GET /api/v1/users — список пользователей
|--------------------------------------------------------------------------
*/

it('requires authentication', function () {
    $this->getJson('/api/v1/users')
        ->assertUnauthorized();
});

it('returns paginated users', function () {
    // 5 целевых + автор токена, который тоже попадает в список.
    $admin = User::factory()->role('admin')->create();
    User::factory()->count(5)->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/users')
        ->assertOk()
        ->assertJsonCount(6, 'data')
        ->assertJsonStructure([
            'data' => [['id', 'name', 'email', 'email_verified_at', 'role', 'permissions', 'blocked', 'created_at', 'updated_at']],
            'links',
            'meta' => ['current_page', 'per_page', 'total'],
        ])
        ->assertJsonMissingPath('data.0.password');
});

it('supports search by name', function () {
    User::factory()->create(['name' => 'Иван Петров']);
    User::factory()->create(['name' => 'Мария Сидорова']);

    $this->withToken(User::factory()->role('admin')->create()->createToken('test')->plainTextToken)
        ->getJson('/api/v1/users?search=Иван')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Иван Петров');
});

it('supports search by email', function () {
    User::factory()->create(['email' => 'alice@example.com']);
    User::factory()->create(['email' => 'bob@example.com']);

    $this->withToken(User::factory()->role('admin')->create()->createToken('test')->plainTextToken)
        ->getJson('/api/v1/users?search=alice')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'alice@example.com');
});

it('excludes soft-deleted users', function () {
    $admin = User::factory()->role('admin')->create();
    $deleted = User::factory()->create();
    $deleted->delete();

    $response = $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/users')
        ->assertOk();

    // В списке остаётся только автор токена.
    $response->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $admin->id);

    // Запись физически цела — это soft delete.
    expect(User::withTrashed()->whereKey($deleted->id)->exists())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| POST /api/v1/users — создание пользователя
|--------------------------------------------------------------------------
*/

it('creates a user with the required role', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/users', [
            'name' => 'Тест Пользователь',
            'email' => 'test@example.com',
            'password' => 'secret12345',
            'role' => 'admin',
        ])
        ->assertCreated()
        ->assertJsonPath('data.email', 'test@example.com')
        ->assertJsonPath('data.name', 'Тест Пользователь')
        ->assertJsonPath('data.role', 'admin')
        ->assertJsonMissingPath('data.password');

    $created = User::where('email', 'test@example.com')->firstOrFail();
    expect(Hash::check('secret12345', (string) $created->password))->toBeTrue()
        ->and($created->roles->pluck('name')->all())->toBe(['admin']);

    // Действие попало в журнал аудита.
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user.created',
        'causer_id' => $admin->id,
        'subject_id' => $created->id,
    ]);
});

it('rejects a user without a role', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/users', [
            'name' => 'Без роли',
            'email' => 'norole@example.com',
            'password' => 'secret12345',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('role');

    expect(User::where('email', 'norole@example.com')->exists())->toBeFalse();
});

it('rejects an unknown role on create', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/users', [
            'name' => 'Неизвестная роль',
            'email' => 'unknownrole@example.com',
            'password' => 'secret12345',
            'role' => 'nonexistent-role',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('role');
});

it('rejects duplicate email', function () {
    $user = User::factory()->create(['email' => 'unique@example.com']);
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/users', [
            'name' => 'Another',
            'email' => 'unique@example.com',
            'password' => 'secret12345',
            'role' => 'user',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('rejects short password', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/users', [
            'name' => 'Test',
            'email' => 'test2@example.com',
            'password' => 'short',
            'role' => 'user',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');
});

/*
|--------------------------------------------------------------------------
| GET /api/v1/users/{user} — один пользователь
|--------------------------------------------------------------------------
*/

it('returns a single user', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson("/api/v1/users/{$user->id}")
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);
});

it('rejects soft-deleted user', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $user->delete();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson("/api/v1/users/{$user->id}")
        ->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| PUT /api/v1/users/{user} — обновление пользователя
|--------------------------------------------------------------------------
*/

it('updates a user', function () {
    $user = User::factory()->create(['name' => 'Old Name']);
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}", [
            'name' => 'New Name',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'New Name');

    // В журнале — имя действия и список изменённых полей, без значений.
    $log = AuditLog::query()
        ->where('action', 'user.updated')
        ->where('subject_id', $user->id)
        ->sole();

    expect($log->causer_id)->toBe($admin->id)
        ->and($log->properties)->toBe(['fields' => ['name']]);
});

it('updates password on user', function () {
    $user = User::factory()->create(['password' => 'oldpassword1']);
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}", [
            'password' => 'newpassword1',
        ])
        ->assertOk();

    expect(Hash::check('newpassword1', (string) $user->fresh()->password))->toBeTrue();
    expect(Hash::check('oldpassword1', (string) $user->fresh()->password))->toBeFalse();
});

it('does not change password when omitted', function () {
    $user = User::factory()->create(['password' => 'original1']);
    $admin = User::factory()->role('admin')->create();

    $originalHash = $user->password;

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}", [
            'name' => 'Updated Name',
        ])
        ->assertOk();

    expect($user->refresh()->password)->toBe($originalHash);
});

it('rejects duplicate email on update', function () {
    $user = User::factory()->create(['email' => 'first@example.com']);
    $other = User::factory()->create(['email' => 'second@example.com']);
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}", [
            'email' => 'second@example.com',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

/*
|--------------------------------------------------------------------------
| DELETE /api/v1/users/{user} — удаление пользователя
|--------------------------------------------------------------------------
*/

it('soft-deletes a user', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/users/{$user->id}")
        ->assertNoContent();

    expect($user->refresh()->trashed())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user.deleted',
        'causer_id' => $admin->id,
        'subject_id' => $user->id,
    ]);
});

it('returns 404 for soft-deleted user on delete', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $user->delete();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/users/{$user->id}")
        ->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| PUT /api/v1/users/{user}/role — назначение единственной роли
|--------------------------------------------------------------------------
*/

it('replaces the single user role', function () {
    $user = User::factory()->role('user')->create();
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/role", ['role' => 'admin'])
        ->assertOk()
        ->assertJsonPath('data.role', 'admin');

    expect($user->fresh()?->roles->pluck('name')->all())->toBe(['admin']);

    // Журнал фиксирует переход роли, а не только итоговое состояние.
    $log = AuditLog::query()
        ->where('action', 'user.role.assigned')
        ->where('subject_id', $user->id)
        ->sole();

    expect($log->properties)->toEqual(['from' => 'user', 'to' => 'admin']);
});

it('requires admin to change a role', function () {
    $user = User::factory()->create();
    $notAdmin = User::factory()->role('user')->create();

    $this->withToken($notAdmin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/role", ['role' => 'admin'])
        ->assertForbidden();

    expect($user->fresh()?->roles->pluck('name')->all())->toBe(['user']);
});

it('rejects role change without a role', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/role", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('role');
});

it('rejects an unknown role on role change', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/role", ['role' => 'nonexistent-role'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('role');
});

it('no longer exposes the multi-role endpoint', function () {
    $user = User::factory()->create();
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/users/{$user->id}/roles", ['roles' => ['admin']])
        ->assertNotFound();
});
