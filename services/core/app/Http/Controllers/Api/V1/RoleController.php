<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Roles\CreateRoleAction;
use App\Actions\Roles\DeleteRoleAction;
use App\Actions\Roles\GetRolePermissionsAction;
use App\Actions\Roles\ListRolesAction;
use App\Actions\Roles\UpdateRoleAction;
use App\Actions\Roles\UpdateRolePermissionsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Roles\StoreRoleRequest;
use App\Http\Requests\Roles\UpdateRolePermissionsRequest;
use App\Http\Requests\Roles\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RoleController extends Controller
{
    /**
     * GET /api/v1/roles — список ролей.
     */
    public function index(ListRolesAction $action): AnonymousResourceCollection
    {
        return RoleResource::collection(
            $action->handle(request()->only(['search', 'per_page']))
        );
    }

    /**
     * POST /api/v1/roles — создать роль.
     */
    public function store(StoreRoleRequest $request, CreateRoleAction $action): JsonResponse
    {
        $role = $action->handle($request->validated());

        return RoleResource::make($role)->response()->setStatusCode(201);
    }

    /**
     * GET /api/v1/roles/{role} — одна роль.
     */
    public function show(Role $role): RoleResource
    {
        return new RoleResource($role);
    }

    /**
     * PUT /api/v1/roles/{role} — обновить роль.
     */
    public function update(UpdateRoleRequest $request, Role $role, UpdateRoleAction $action): RoleResource
    {
        $action->handle($role, $request->validated());

        return new RoleResource($role->refresh());
    }

    /**
     * DELETE /api/v1/roles/{role} — удалить роль (soft delete).
     */
    public function destroy(Role $role, DeleteRoleAction $action): Response
    {
        $action->handle($role);

        return response()->noContent();
    }

    /**
     * GET /api/v1/roles/{role}/permissions — набор прав роли.
     */
    public function permissions(Role $role, GetRolePermissionsAction $action): JsonResponse
    {
        return response()->json([
            'data' => $action->handle($role),
        ]);
    }

    /**
     * PUT /api/v1/roles/{role}/permissions — заменить набор прав роли.
     */
    public function updatePermissions(UpdateRolePermissionsRequest $request, Role $role, UpdateRolePermissionsAction $action): JsonResponse
    {
        /** @var list<string> $permissions */
        $permissions = $request->validated()['permissions'];

        return response()->json([
            'data' => $action->handle($role, $permissions),
        ]);
    }
}
