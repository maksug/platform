<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Menu\CreateMenuItemAction;
use App\Actions\Menu\DeleteMenuItemAction;
use App\Actions\Menu\ListMenuItemsAction;
use App\Actions\Menu\UpdateMenuItemAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\StoreMenuItemRequest;
use App\Http\Requests\Menu\UpdateMenuItemRequest;
use App\Http\Resources\MenuItemResource;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MenuItemController extends Controller
{
    /**
     * GET /api/v1/menu-items — список пунктов меню для редактора.
     */
    public function index(ListMenuItemsAction $action): AnonymousResourceCollection
    {
        return MenuItemResource::collection($action->handle());
    }

    /**
     * POST /api/v1/menu-items — создать пункт меню.
     */
    public function store(StoreMenuItemRequest $request, CreateMenuItemAction $action): JsonResponse
    {
        $item = $action->handle($request->validated());

        return MenuItemResource::make($item)->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/menu-items/{menuItem} — обновить пункт меню.
     */
    public function update(UpdateMenuItemRequest $request, MenuItem $menuItem, UpdateMenuItemAction $action): MenuItemResource
    {
        $action->handle($menuItem, $request->validated());

        return new MenuItemResource($menuItem->refresh());
    }

    /**
     * DELETE /api/v1/menu-items/{menuItem} — удалить пункт меню (soft delete).
     */
    public function destroy(MenuItem $menuItem, DeleteMenuItemAction $action): Response
    {
        $action->handle($menuItem);

        return response()->noContent();
    }
}
