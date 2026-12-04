<?php

namespace App\Exceptions;

use DomainException;

/**
 * Роль нельзя удалить, пока она назначена пользователям: иначе пользователи
 * остались бы без роли, а роль у пользователя обязательна.
 */
class RoleInUseException extends DomainException
{
    public function __construct(string $message = 'Роль назначена пользователям и не может быть удалена.')
    {
        parent::__construct($message);
    }
}
