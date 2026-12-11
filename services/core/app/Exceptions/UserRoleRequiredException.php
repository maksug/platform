<?php

namespace App\Exceptions;

use DomainException;

/**
 * Пользователь обязан иметь ровно одну роль: оставить его без роли нельзя.
 *
 * Сообщение — ключ перевода (lang/{locale}/api.php), не готовый текст.
 */
class UserRoleRequiredException extends DomainException
{
    public const MESSAGE_KEY = 'api.role.required';

    public function __construct(string $message = self::MESSAGE_KEY)
    {
        parent::__construct($message);
    }

    public function translationKey(): string
    {
        return $this->getMessage();
    }
}
