<?php

namespace App\Actions\Help;

use App\Models\HelpArticle;
use App\Support\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

/**
 * Сценарий: список опубликованных статей помощи для каталога.
 */
final class ListHelpArticlesAction extends Action
{
    /**
     * @return Collection<int, HelpArticle>
     */
    public function handle(?string $search = null): Collection
    {
        return HelpArticle::query()
            ->where('is_published', true)
            ->when($search !== null && trim($search) !== '', function ($query) use ($search): void {
                $term = trim($search);
                $query->where(function ($inner) use ($term): void {
                    $inner->where('title', 'ilike', "%{$term}%")
                        ->orWhere('slug', 'ilike', "%{$term}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
