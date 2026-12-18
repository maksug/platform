<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Help\GetHelpArticleByContextAction;
use App\Actions\Help\GetHelpArticleBySlugAction;
use App\Actions\Help\ListHelpArticlesAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\HelpArticleResource;
use App\Http\Resources\HelpArticleSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Чтение помощи. Доступно любому аутентифицированному пользователю
 * (маршруты под auth:sanctum, без права).
 */
class HelpController extends Controller
{
    /**
     * GET /api/v1/help — каталог опубликованных статей.
     */
    public function index(Request $request, ListHelpArticlesAction $action): AnonymousResourceCollection
    {
        /** @var string|null $search */
        $search = $request->query('search');

        return HelpArticleSummaryResource::collection($action->handle($search));
    }

    /**
     * GET /api/v1/help/context/{context} — контекстная подсказка по ключу.
     */
    public function context(string $context, GetHelpArticleByContextAction $action): HelpArticleResource
    {
        return new HelpArticleResource($action->handle($context));
    }

    /**
     * GET /api/v1/help/{slug} — одна опубликованная статья.
     */
    public function show(string $slug, GetHelpArticleBySlugAction $action): HelpArticleResource
    {
        return new HelpArticleResource($action->handle($slug));
    }
}
