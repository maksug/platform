<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Roles\ListPermissionsAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PermissionController extends Controller
{
    /**
     * GET /api/v1/permissions — каталог прав доступа.
     */
    public function index(ListPermissionsAction $action): AnonymousResourceCollection
    {
        return PermissionResource::collection($action->handle());
    }
}
