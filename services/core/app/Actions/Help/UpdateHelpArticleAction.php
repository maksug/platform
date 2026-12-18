<?php

namespace App\Actions\Help;

use App\Models\HelpArticle;
use App\Services\Audit\AuditLogger;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: обновление статьи помощи.
 */
final class UpdateHelpArticleAction extends Action
{
    /**
     * @var list<string>
     */
    private const FIELDS = [
        'slug',
        'title',
        'content',
        'context_key',
        'sort_order',
        'is_published',
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(HelpArticle $article, array $attributes): HelpArticle
    {
        $changed = [];

        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $attributes)) {
                continue;
            }

            if ($article->getAttribute($field) !== $attributes[$field]) {
                $changed[] = $field;
            }
        }

        $article->update($attributes);

        if ($changed !== []) {
            $this->audit->log(AuditAction::HelpArticleUpdated, $article, ['fields' => $changed]);
        }

        return $article;
    }
}
