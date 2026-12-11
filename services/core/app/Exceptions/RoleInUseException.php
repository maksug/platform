<?php

namespace App\Exceptions;

use DomainException;

/**
 * Роль нельзя удалить, пока она назначена пользователям: иначе пользователи
 * остались бы без роли, а роль у пользователя обязательна.
 *
 * Сообщение — ключ перевода (lang/{locale}/api.php), не готовый текст.
 */
class RoleInUseException extends DomainException
{
    public const MESSAGE_KEY = 'api.role.in_use';

    public function __construct(string $message = self::MESSAGE_KEY)
    {
        parent::__construct($message);
    }

    public function translationKey(): string
    {
        return $this->getMessage();
    }
}
