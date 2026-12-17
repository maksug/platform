<?php

namespace App\Actions\Menu;

use App\Models\MenuItem;
use App\Services\Audit\AuditLogger;
use App\Services\Menu\MenuItemService;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: обновление пункта меню.
 */
final class UpdateMenuItemAction extends Action
{
    /**
     * @var list<string>
     */
    private const FIELDS = [
        'parent_id',
        'label',
        'icon',
        'route_name',
        'url',
        'sort_order',
        'permission',
        'requires_auth',
    ];

    public function __construct(
        private readonly MenuItemService $items,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(MenuItem $item, array $attributes): MenuItem
    {
        $parentId = $attributes['parent_id'] ?? null;
        $this->items->assertNoCycle($item, is_int($parentId) ? $parentId : null);

        $changed = [];

        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $attributes)) {
                continue;
            }

            if ($item->getAttribute($field) !== $attributes[$field]) {
                $changed[] = $field;
            }
        }

        $item->update($attributes);

        if ($changed !== []) {
            $this->audit->log(AuditAction::MenuItemUpdated, $item, ['fields' => $changed]);
        }

        return $item;
    }
}
