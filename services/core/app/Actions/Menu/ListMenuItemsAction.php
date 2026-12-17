<?php

namespace App\Actions\Menu;

use App\Models\MenuItem;
use App\Support\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

/**
 * Сценарий: список пунктов меню для редактора (включая скрытые от анонима).
 */
final class ListMenuItemsAction extends Action
{
    /**
     * @return Collection<int, MenuItem>
     */
    public function handle(): Collection
    {
        return MenuItem::query()
            ->orderByRaw('parent_id IS NULL DESC')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
