<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| Локализация сообщений API (Accept-Language)
|--------------------------------------------------------------------------
|
| Язык ответа выбирается заголовком Accept-Language: поддерживаются `en`
| и `ru`, сравнение — по основному подтегу (`ru-RU` → `ru`). Если язык
| не поддерживается, остаётся локаль приложения (`APP_LOCALE`, en).
|
*/

it('returns messages in the language requested by accept-language', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $this->withHeader('Accept-Language', 'ru-RU,ru;q=0.9,en;q=0.8')
        ->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Неверные учётные данные')
        ->assertJsonPath('errors.email.0', 'Неверные учётные данные')
        ->assertHeader('Vary', 'Accept-Language');
});

it('honours q-weights in accept-language', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $this->withHeader('Accept-Language', 'en;q=0.9,ru;q=0.8')
        ->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'The provided credentials are incorrect.');
});

it('falls back to the application locale for unsupported languages', function () {
    $user = User::factory()->create(['password' => 'secret-password']);

    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')
        ->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'The provided credentials are incorrect.');
});

it('localizes validation messages', function () {
    $response = $this->withHeader('Accept-Language', 'ru')
        ->postJson('/api/v1/auth/token', [])
        ->assertUnprocessable();

    // Итоговое сообщение собирается из первой ошибки валидации, поэтому
    // оно тоже русское. Суффикс «(and N more errors)» остаётся английским:
    // его формирует фреймворк, ключа перевода нет.
    expect($response->json('message'))->toContain('Поле email обязательно для заполнения.')
        ->and($response->json('errors.email.0'))->toBe('Поле email обязательно для заполнения.')
        ->and($response->json('errors.password.0'))->toBe('Поле пароль обязательно для заполнения.');
});

it('localizes unauthenticated errors', function () {
    $this->withHeader('Accept-Language', 'ru')
        ->getJson('/api/v1/me')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Требуется аутентификация.');
});

it('localizes forbidden errors', function () {
    $user = User::factory()->role('user')->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->withHeader('Accept-Language', 'ru')
        ->getJson('/api/v1/audit-logs')
        ->assertForbidden()
        ->assertJsonPath('message', 'Доступ запрещён.');
});
