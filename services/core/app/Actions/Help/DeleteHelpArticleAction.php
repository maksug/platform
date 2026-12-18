<?php

namespace App\Actions\Help;

use App\Models\HelpArticle;
use App\Services\Audit\AuditLogger;
use App\Support\Actions\Action;
use App\Support\Audit\AuditAction;

/**
 * Сценарий: удаление статьи помощи (soft delete).
 */
final class DeleteHelpArticleAction extends Action
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(HelpArticle $article): void
    {
        $title = $article->title;

        $article->delete();

        // Название сохраняем в properties: после мягкого удаления статья может
        // быть воссоздана заново.
        $this->audit->log(AuditAction::HelpArticleDeleted, $article, ['name' => $title]);
    }
}
