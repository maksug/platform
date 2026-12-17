<?php

namespace App\Actions\Menu;

use App\Models\MenuItem;
use App\Services\Audit\AuditLogger;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: создание пункта меню.
 */
final class CreateMenuItemAction extends Action
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{parent_id?: int|null, label: string, icon?: string|null, route_name?: string|null, url?: string|null, sort_order?: int|null, permission?: string|null, requires_auth?: bool}  $attributes
     */
    public function handle(array $attributes): MenuItem
    {
        $item = MenuItem::create([
            'parent_id' => $attributes['parent_id'] ?? null,
            'label' => $attributes['label'],
            'icon' => $attributes['icon'] ?? null,
            'route_name' => $attributes['route_name'] ?? null,
            'url' => $attributes['url'] ?? null,
            'sort_order' => $attributes['sort_order'] ?? 0,
            'permission' => $attributes['permission'] ?? null,
            'requires_auth' => $attributes['requires_auth'] ?? true,
        ]);

        $this->audit->log(AuditAction::MenuItemCreated, $item, ['name' => $item->label]);

        return $item;
    }
}
