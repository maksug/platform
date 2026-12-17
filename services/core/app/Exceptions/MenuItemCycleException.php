<?php

namespace App\Exceptions;

use DomainException;

/**
 * Родителем пункта не может быть его собственный потомок: иначе в дереве
 * появляется цикл и обход дерева зацикливается.
 *
 * Сообщение — ключ перевода (lang/{locale}/api.php), не готовый текст.
 */
class MenuItemCycleException extends DomainException
{
    public const MESSAGE_KEY = 'api.menu.cycle';

    public function __construct(string $message = self::MESSAGE_KEY)
    {
        parent::__construct($message);
    }

    public function translationKey(): string
    {
        return $this->getMessage();
    }
}
