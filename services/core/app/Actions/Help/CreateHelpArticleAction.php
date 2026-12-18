<?php

namespace App\Actions\Help;

use App\Models\HelpArticle;
use App\Services\Audit\AuditLogger;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: создание статьи помощи.
 */
final class CreateHelpArticleAction extends Action
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{slug: string, title: string, content: string, context_key?: string|null, sort_order?: int|null, is_published?: bool}  $attributes
     */
    public function handle(array $attributes): HelpArticle
    {
        $article = HelpArticle::create([
            'slug' => $attributes['slug'],
            'title' => $attributes['title'],
            'content' => $attributes['content'],
            'context_key' => $attributes['context_key'] ?? null,
            'sort_order' => $attributes['sort_order'] ?? 0,
            'is_published' => $attributes['is_published'] ?? true,
        ]);

        $this->audit->log(AuditAction::HelpArticleCreated, $article, ['name' => $article->title]);

        return $article;
    }
}
