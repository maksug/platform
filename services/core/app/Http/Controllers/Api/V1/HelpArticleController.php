<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Help\CreateHelpArticleAction;
use App\Actions\Help\DeleteHelpArticleAction;
use App\Actions\Help\ListHelpArticlesForEditorAction;
use App\Actions\Help\UpdateHelpArticleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Help\StoreHelpArticleRequest;
use App\Http\Requests\Help\UpdateHelpArticleRequest;
use App\Http\Resources\HelpArticleResource;
use App\Http\Resources\HelpArticleSummaryResource;
use App\Models\HelpArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Редактор статей помощи. Все действия закрыты правом `help.manage`.
 */
class HelpArticleController extends Controller
{
    /**
     * GET /api/v1/help-articles — список всех статей (включая черновики).
     */
    public function index(ListHelpArticlesForEditorAction $action): AnonymousResourceCollection
    {
        return HelpArticleSummaryResource::collection($action->handle());
    }

    /**
     * GET /api/v1/help-articles/{helpArticle} — одна статья (включая черновик).
     */
    public function show(HelpArticle $helpArticle): HelpArticleResource
    {
        return new HelpArticleResource($helpArticle);
    }

    /**
     * POST /api/v1/help-articles — создать статью.
     */
    public function store(StoreHelpArticleRequest $request, CreateHelpArticleAction $action): JsonResponse
    {
        $article = $action->handle($request->validated());

        return HelpArticleResource::make($article)->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/help-articles/{helpArticle} — обновить статью.
     */
    public function update(UpdateHelpArticleRequest $request, HelpArticle $helpArticle, UpdateHelpArticleAction $action): HelpArticleResource
    {
        $action->handle($helpArticle, $request->validated());

        return new HelpArticleResource($helpArticle->refresh());
    }

    /**
     * DELETE /api/v1/help-articles/{helpArticle} — удалить статью (soft delete).
     */
    public function destroy(HelpArticle $helpArticle, DeleteHelpArticleAction $action): Response
    {
        $action->handle($helpArticle);

        return response()->noContent();
    }
}
