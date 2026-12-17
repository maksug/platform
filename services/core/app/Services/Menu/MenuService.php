<?php

namespace App\Services\Menu;

use App\Data\MenuNodeData;
use App\Models\MenuItem;
use App\Models\User;

/**
 * Правила меню: доступность пунктов и сборка дерева.
 *
 * Пункт виден, если он помечен публичным (`requires_auth = false`) либо
 * пользователь вошёл и у него есть право пункта (`permission IS NULL` —
 * виден любому вошедшему). Ветка скрывается целиком: если родитель
 * недоступен, дети недоступны тоже — иначе меню раскрывал бы то, что
 * родитель прячет.
 */
class MenuService
{
    /**
     * Дерево меню для пользователя (или анонима, если пользователь не передан).
     *
     * @return list<MenuNodeData>
     */
    public function treeFor(?User $user): array
    {
        $items = MenuItem::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        /** @var array<int, list<MenuItem>> $childrenOf */
        $childrenOf = [];

        foreach ($items as $item) {
            if ($item->parent_id !== null) {
                $childrenOf[$item->parent_id][] = $item;
            }
        }

        $nodes = [];

        foreach ($items->filter(static fn (MenuItem $item): bool => $item->parent_id === null) as $root) {
            $node = $this->node($root, $user, $childrenOf);

            if ($node !== null) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /**
     * @param  array<int, list<MenuItem>>  $childrenOf
     */
    private function node(MenuItem $item, ?User $user, array $childrenOf): ?MenuNodeData
    {
        if (! $this->isVisible($item, $user)) {
            return null;
        }

        $children = [];

        foreach ($childrenOf[$item->id] ?? [] as $child) {
            $node = $this->node($child, $user, $childrenOf);

            if ($node !== null) {
                $children[] = $node;
            }
        }

        // Пустая группа (без ссылки и видимых детей) меню не засоряет.
        if ($children === [] && $item->route_name === null && $item->url === null) {
            return null;
        }

        return new MenuNodeData(
            id: $item->id,
            label: $item->label,
            icon: $item->icon,
            routeName: $item->route_name,
            url: $item->url,
            permission: $item->permission,
            requiresAuth: $item->requires_auth,
            children: $children,
        );
    }

    private function isVisible(MenuItem $item, ?User $user): bool
    {
        if (! $item->requires_auth) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($item->permission === null) {
            return true;
        }

        // can() вместо hasPermissionTo(): неизвестное право не должно бросать
        // исключение на чтении меню — просто скрываем пункт.
        return $user->can($item->permission);
    }
}
