<?php

namespace App\Exceptions;

use DomainException;

/**
 * Админ не может заблокировать собственную учётную запись: это лишило бы его
 * доступа, а разблокировать запись в одиночку уже нечем.
 *
 * Сообщение — ключ перевода (lang/{locale}/api.php), не готовый текст.
 */
class SelfBlockException extends DomainException
{
    public const MESSAGE_KEY = 'api.user.self_block';

    public function __construct(string $message = self::MESSAGE_KEY)
    {
        parent::__construct($message);
    }

    public function translationKey(): string
    {
        return $this->getMessage();
    }
}
