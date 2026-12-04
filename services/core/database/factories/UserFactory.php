<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<model-property<User>, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Роль обязательна: пользователь создаётся ровно с одной ролью.
     * По умолчанию — `Role::DEFAULT_ROLE`, роль берётся из таблицы `roles`,
     * поэтому набор расширяется данными, а не кодом.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (User $user) => $this->applyRole($user, Role::DEFAULT_ROLE));
    }

    /**
     * Пользователь с указанной ролью (заменяет роль по умолчанию).
     */
    public function role(string $name): static
    {
        return $this->afterCreating(fn (User $user) => $this->applyRole($user, $name));
    }

    /**
     * Одна роль на пользователя — синхронизация заменяет текущую.
     */
    private function applyRole(User $user, string $name): void
    {
        $user->syncRoles([Role::findOrCreate($name, Role::GUARD)]);
    }
}
