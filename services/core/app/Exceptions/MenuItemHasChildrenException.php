<?php

namespace App\Exceptions;

use DomainException;

/**
 * Пункт меню нельзя удалить, пока у него есть дочерние пункты: иначе
 * поддерево повисло бы без родителя.
 *
 * Сообщение — ключ перевода (lang/{locale}/api.php), не готовый текст.
 */
class MenuItemHasChildrenException extends DomainException
{
    public const MESSAGE_KEY = 'api.menu.has_children';

    public function __construct(string $message = self::MESSAGE_KEY)
    {
        parent::__construct($message);
    }

    public function translationKey(): string
    {
        return $this->getMessage();
    }
}
