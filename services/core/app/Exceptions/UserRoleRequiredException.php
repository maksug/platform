<?php

namespace App\Exceptions;

use DomainException;

/**
 * Пользователь обязан иметь ровно одну роль: оставить его без роли нельзя.
 */
class UserRoleRequiredException extends DomainException
{
    public function __construct(string $message = 'Пользователю обязательна роль.')
    {
        parent::__construct($message);
    }
}
