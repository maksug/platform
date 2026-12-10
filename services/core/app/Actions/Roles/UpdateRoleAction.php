<?php

namespace App\Actions\Roles;

use App\Models\Role;
use App\Services\Audit\AuditLogger;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: обновление роли.
 */
final class UpdateRoleAction extends Action
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{name: string}  $attributes
     */
    public function handle(Role $role, array $attributes): void
    {
        $previous = $role->name;

        $role->update([
            'name' => $attributes['name'],
        ]);

        if ($previous !== $role->name) {
            $this->audit->log(AuditAction::RoleUpdated, $role, [
                'from' => $previous,
                'to' => $role->name,
            ]);
        }
    }
}
