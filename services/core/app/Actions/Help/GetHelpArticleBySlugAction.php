<?php

namespace App\Actions\Help;

use App\Models\HelpArticle;
use App\Support\Actions\Action;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Сценарий: одна опубликованная статья помощи по slug.
 */
final class GetHelpArticleBySlugAction extends Action
{
    public function handle(string $slug): HelpArticle
    {
        $article = HelpArticle::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first();

        if ($article === null) {
            throw new ModelNotFoundException;
        }

        return $article;
    }
}
