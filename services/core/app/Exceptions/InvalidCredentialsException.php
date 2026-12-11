<?php

namespace App\Exceptions;

use DomainException;

/**
 * Неверный email или пароль. Сообщение — ключ перевода: готовый текст
 * подставляет рендер в bootstrap/app.php на языке запроса.
 */
class InvalidCredentialsException extends DomainException
{
    public const MESSAGE_KEY = 'api.auth.invalid_credentials';

    public function __construct(string $message = self::MESSAGE_KEY)
    {
        parent::__construct($message);
    }

    public function translationKey(): string
    {
        return $this->getMessage();
    }
}
