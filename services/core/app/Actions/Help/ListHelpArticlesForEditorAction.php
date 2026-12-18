<?php

namespace App\Actions\Help;

use App\Models\HelpArticle;
use App\Support\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

/**
 * Сценарий: список всех статей помощи для редактора (включая черновики).
 */
final class ListHelpArticlesForEditorAction extends Action
{
    /**
     * @return Collection<int, HelpArticle>
     */
    public function handle(): Collection
    {
        return HelpArticle::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
