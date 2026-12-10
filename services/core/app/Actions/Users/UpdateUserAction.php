<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Users\UserService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: обновление пользователя.
 */
final class UpdateUserAction extends Action
{
    public function __construct(
        private readonly UserService $users,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{name?: string, email?: string, password?: string}  $attributes
     */
    public function handle(User $user, array $attributes): void
    {
        $this->users->update($user, $attributes);

        // В журнал попадают только имена изменённых атрибутов — значения
        // (в том числе пароль) в аудите не хранятся.
        $fields = array_values(array_filter(
            array_keys($user->getChanges()),
            static fn (string $field): bool => $field !== 'updated_at',
        ));

        if ($fields !== []) {
            $this->audit->log(AuditAction::UserUpdated, $user, ['fields' => $fields]);
        }
    }
}
