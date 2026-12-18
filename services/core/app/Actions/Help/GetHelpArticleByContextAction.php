<?php

namespace App\Actions\Help;

use App\Models\HelpArticle;
use App\Support\Actions\Action;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Сценарий: контекстная подсказка — опубликованная статья по ключу элемента.
 */
final class GetHelpArticleByContextAction extends Action
{
    public function handle(string $context): HelpArticle
    {
        $article = HelpArticle::query()
            ->where('context_key', $context)
            ->where('is_published', true)
            ->first();

        if ($article === null) {
            throw new ModelNotFoundException;
        }

        return $article;
    }
}
