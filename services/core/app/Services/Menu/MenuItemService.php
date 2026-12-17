<?php

namespace App\Services\Menu;

use App\Exceptions\MenuItemCycleException;
use App\Models\MenuItem;

/**
 * Правила пунктов меню: отсутствие циклов в дереве.
 *
 * Родитель проверяется на существование валидацией запроса; здесь — только
 * защита от цикла при смене родителя.
 */
class MenuItemService
{
    /**
     * Подъём по предкам не должен возвращать к самому пункту.
     *
     * @throws MenuItemCycleException новый родитель — потомок пункта
     */
    public function assertNoCycle(MenuItem $item, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        $seen = [$item->id];
        $current = $parentId;

        while ($current !== null) {
            if (in_array($current, $seen, true)) {
                throw new MenuItemCycleException;
            }

            $seen[] = $current;

            $parent = MenuItem::query()->find($current);
            $current = $parent?->parent_id;
        }
    }
}
