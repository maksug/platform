<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Menu\GetMenuAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\MenuNodeResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuController extends Controller
{
    /**
     * GET /api/v1/menu — дерево меню.
     *
     * Маршрут публичный: маршрут без `auth:sanctum`. Если Bearer-токен
     * передан и валиден, пользователь резолвится и меню фильтруется по
     * его правам; без токена отдаются только пункты `requires_auth = false`.
     */
    public function show(Request $request, GetMenuAction $action): AnonymousResourceCollection
    {
        /** @var User|null $user */
        $user = $request->user('sanctum');

        return MenuNodeResource::collection($action->handle($user));
    }
}
