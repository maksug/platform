<?php

namespace App\Actions\Menu;

use App\Data\MenuNodeData;
use App\Models\User;
use App\Services\Menu\MenuService;
use App\Support\Actions\Action;

/**
 * Сценарий: дерево меню для пользователя (или анонима).
 */
final class GetMenuAction extends Action
{
    public function __construct(private readonly MenuService $menu) {}

    /**
     * @return list<MenuNodeData>
     */
    public function handle(?User $user): array
    {
        return $this->menu->treeFor($user);
    }
}
