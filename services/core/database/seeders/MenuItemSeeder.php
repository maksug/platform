<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;

/**
 * Стартовое меню админки.
 *
 * Идемпотентно: `firstOrCreate` по route_name, существующие пункты не
 * перезаписываются — правки, сделанные через админку, сохраняются.
 *
 * Публичные пункты клиентского меню (requires_auth = false) сюда не входят:
 * они добавляются через админку по мере появления страниц клиента.
 */
class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['label' => 'Панель', 'route_name' => 'dashboard', 'icon' => 'mdi:view-dashboard', 'permission' => null, 'sort_order' => 10],
            ['label' => 'Пользователи', 'route_name' => 'users', 'icon' => 'mdi:account-group', 'permission' => 'users.view', 'sort_order' => 20],
            ['label' => 'Роли', 'route_name' => 'roles', 'icon' => 'mdi:shield-account', 'permission' => 'roles.view', 'sort_order' => 30],
            ['label' => 'Права', 'route_name' => 'permissions', 'icon' => 'mdi:key-outline', 'permission' => 'roles.view', 'sort_order' => 40],
            ['label' => 'Журнал действий', 'route_name' => 'audit-logs', 'icon' => 'mdi:history', 'permission' => 'audit.view', 'sort_order' => 50],
            ['label' => 'Меню', 'route_name' => 'menu', 'icon' => 'mdi:menu', 'permission' => 'menu.manage', 'sort_order' => 60],
            ['label' => 'Помощь', 'route_name' => 'help', 'icon' => 'mdi:help-circle-outline', 'permission' => null, 'sort_order' => 70],
            ['label' => 'Редактор помощи', 'route_name' => 'help-edit', 'icon' => 'mdi:book-edit-outline', 'permission' => 'help.manage', 'sort_order' => 80],
        ];

        foreach ($items as $item) {
            MenuItem::firstOrCreate(
                ['route_name' => $item['route_name']],
                [
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'permission' => $item['permission'],
                    'sort_order' => $item['sort_order'],
                    'requires_auth' => true,
                ],
            );
        }
    }
}
