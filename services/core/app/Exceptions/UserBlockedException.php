<?php

namespace App\Exceptions;

use DomainException;

/**
 * Вход заблокированной учётной записи запрещён. Бросается сервисом токенов
 * после проверки пароля: иначе блокировка была бы только записью в БД.
 *
 * Сообщение — ключ перевода (lang/{locale}/api.php), не готовый текст.
 */
class UserBlockedException extends DomainException
{
    public const MESSAGE_KEY = 'api.user.blocked';

    public function __construct(string $message = self::MESSAGE_KEY)
    {
        parent::__construct($message);
    }

    public function translationKey(): string
    {
        return $this->getMessage();
    }
}
