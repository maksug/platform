<?php

use App\Models\Role;
use App\Models\User;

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
});
