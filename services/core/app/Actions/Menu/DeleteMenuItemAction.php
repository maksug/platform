<?php

namespace App\Actions\Menu;

use App\Exceptions\MenuItemHasChildrenException;
use App\Models\MenuItem;
use App\Services\Audit\AuditLogger;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: удаление пункта меню (soft delete).
 *
 * Пункт с дочерними не удаляется: поддерево осталось бы без родителя.
 */
final class DeleteMenuItemAction extends Action
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws MenuItemHasChildrenException у пункта есть дочерние пункты
     */
    public function handle(MenuItem $item): void
    {
        if ($item->children()->exists()) {
            throw new MenuItemHasChildrenException;
        }

        $name = $item->label;

        $item->delete();

        // Имя сохраняем в properties: после мягкого удаления пункт может
        // быть воссоздан заново.
        $this->audit->log(AuditAction::MenuItemDeleted, $item, ['name' => $name]);
    }
}
