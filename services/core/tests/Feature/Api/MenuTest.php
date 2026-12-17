<?php

use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| GET /api/v1/menu — публичное дерево меню
|--------------------------------------------------------------------------
|
| Маршрут без auth:sanctum: гость видит только requires_auth = false,
| вошедший — публичные пункты плюс пункты по своим правам. Ветка скрывается
| целиком, если родитель недоступен.
|
*/

it('returns only public items for a guest', function () {
    MenuItem::factory()->create(['label' => 'Главная', 'route_name' => 'home', 'requires_auth' => false]);
    MenuItem::factory()->create(['label' => 'Вход', 'route_name' => 'login', 'requires_auth' => true]);

    $this->getJson('/api/v1/menu')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', 'Главная')
        ->assertJsonPath('data.0.children', []);
});

it('returns items visible to an authenticated user', function () {
    $user = User::factory()->role('user')->create();

    MenuItem::factory()->create(['label' => 'Главная', 'route_name' => 'home', 'requires_auth' => false, 'sort_order' => 10]);
    MenuItem::factory()->create(['label' => 'Профиль', 'route_name' => 'profile', 'requires_auth' => true, 'sort_order' => 20]);
    MenuItem::factory()->create(['label' => 'Журнал', 'route_name' => 'audit-logs', 'permission' => 'audit.view', 'sort_order' => 30]);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/menu')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.label', 'Главная')
        ->assertJsonPath('data.1.label', 'Профиль');
});

it('shows permission-gated items to a user with the permission', function () {
    $admin = User::factory()->role('admin')->create();

    MenuItem::factory()->create(['label' => 'Журнал', 'route_name' => 'audit-logs', 'permission' => 'audit.view']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/menu')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', 'Журнал');
});

it('hides a branch when the parent is not visible', function () {
    $user = User::factory()->role('user')->create();

    $parent = MenuItem::factory()->create([
        'label' => 'Раздел',
        'route_name' => null,
        'url' => null,
        'permission' => 'audit.view',
    ]);
    MenuItem::factory()->create(['parent_id' => $parent->id, 'label' => 'Подраздел', 'route_name' => 'sub']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/menu')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('builds a nested tree for a user who sees the parent', function () {
    $admin = User::factory()->role('admin')->create();

    $parent = MenuItem::factory()->create(['label' => 'Раздел', 'route_name' => null, 'url' => null]);
    MenuItem::factory()->create(['parent_id' => $parent->id, 'label' => 'Подраздел', 'route_name' => 'sub']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/menu')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', 'Раздел')
        ->assertJsonCount(1, 'data.0.children')
        ->assertJsonPath('data.0.children.0.label', 'Подраздел');
});

/*
|--------------------------------------------------------------------------
| CRUD /api/v1/menu-items — редактирование меню (permission:menu.manage)
|--------------------------------------------------------------------------
*/

it('requires menu.manage for the menu items list', function () {
    $user = User::factory()->role('user')->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/menu-items')
        ->assertForbidden();
});

it('lists menu items for admin', function () {
    $admin = User::factory()->role('admin')->create();
    MenuItem::factory()->count(3)->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/menu-items')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [[
                'id', 'parent_id', 'label', 'icon', 'route_name', 'url',
                'sort_order', 'permission', 'requires_auth', 'created_at', 'updated_at',
            ]],
        ]);
});

it('creates a menu item and logs it', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/menu-items', [
            'label' => 'Отчёты',
            'route_name' => 'reports',
            'permission' => 'users.view',
        ])
        ->assertCreated()
        ->assertJsonPath('data.label', 'Отчёты')
        ->assertJsonPath('data.permission', 'users.view');

    $this->assertDatabaseHas('audit_logs', ['action' => 'menu_item.created']);
});

it('rejects route_name together with url', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/menu-items', [
            'label' => 'Ссылка',
            'route_name' => 'reports',
            'url' => 'https://example.com',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('route_name');
});

it('rejects an unknown permission on create', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/menu-items', [
            'label' => 'Отчёты',
            'route_name' => 'reports',
            'permission' => 'nope.nope',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('permission');
});

it('updates a menu item and logs the changed fields', function () {
    $admin = User::factory()->role('admin')->create();
    $item = MenuItem::factory()->create(['label' => 'Старое']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/menu-items/{$item->id}", ['label' => 'Новое'])
        ->assertOk()
        ->assertJsonPath('data.label', 'Новое');

    $log = AuditLog::query()
        ->where('action', 'menu_item.updated')
        ->sole();

    expect($log->properties)->toEqual(['fields' => ['label']]);
});

it('rejects making a descendant the parent', function () {
    $admin = User::factory()->role('admin')->create();
    $parent = MenuItem::factory()->create();
    $child = MenuItem::factory()->create(['parent_id' => $parent->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/menu-items/{$parent->id}", ['parent_id' => $child->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('parent_id');
});

it('refuses to delete a menu item with children', function () {
    $admin = User::factory()->role('admin')->create();
    $parent = MenuItem::factory()->create();
    MenuItem::factory()->create(['parent_id' => $parent->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/menu-items/{$parent->id}")
        ->assertStatus(409);

    expect($parent->fresh()?->trashed())->toBeFalse();
});

it('soft-deletes a menu item and logs it', function () {
    $admin = User::factory()->role('admin')->create();
    $item = MenuItem::factory()->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/menu-items/{$item->id}")
        ->assertNoContent();

    expect($item->refresh()->trashed())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'menu_item.deleted',
        'subject_id' => $item->id,
    ]);
});
