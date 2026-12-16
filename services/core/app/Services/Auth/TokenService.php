<?php

namespace App\Services\Auth;

use App\Data\IssuedTokenData;
use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\UserBlockedException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class TokenService
{
    /**
     * Выдаёт токен Sanctum после проверки учётных данных.
     *
     * @throws InvalidCredentialsException
     * @throws UserBlockedException если учётная запись заблокирована админом
     */
    public function issue(string $email, string $password, string $deviceName = 'api'): IssuedTokenData
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            throw new InvalidCredentialsException;
        }

        // Проверка идёт после пароля: иначе факт существования учётной записи
        // выдавался бы раньше, чем неверный пароль.
        if ($user->isBlocked()) {
            throw new UserBlockedException;
        }

        /** @var string $token */
        $token = $user->createToken($deviceName)->plainTextToken;

        return new IssuedTokenData(token: $token, user: $user);
    }

    /**
     * Отзывает текущий токен пользователя.
     */
    public function revoke(User $user): void
    {
        /** @var PersonalAccessToken $token */
        $token = $user->currentAccessToken();

        $token->delete();
    }

    /**
     * Отзывает все токены пользователя: блокировка завершает его сессии,
     * иначе токен, выданный до блокировки, продолжил бы работать.
     */
    public function revokeAll(User $user): void
    {
        $user->tokens()->delete();
    }
}
