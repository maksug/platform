<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Users\AssignRoleAction;
use App\Actions\Users\CreateUserAction;
use App\Actions\Users\DeleteUserAction;
use App\Actions\Users\ListUsersAction;
use App\Actions\Users\UpdateUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\AssignRoleRequest;
use App\Http\Requests\Users\IndexUsersRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class UserController extends Controller
{
    /**
     * GET /api/v1/users — список пользователей.
     */
    public function index(IndexUsersRequest $request, ListUsersAction $action): AnonymousResourceCollection
    {
        return UserResource::collection(
            $action->handle($request->validated())
        );
    }

    /**
     * POST /api/v1/users — создание пользователя.
     */
    public function store(StoreUserRequest $request, CreateUserAction $action): JsonResponse
    {
        $user = $action->handle($request->validated());

        return UserResource::make($user)->response()->setStatusCode(201);
    }

    /**
     * GET /api/v1/users/{user} — один пользователь.
     */
    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    /**
     * PUT /api/v1/users/{user} — обновление пользователя.
     */
    public function update(UpdateUserRequest $request, User $user, UpdateUserAction $action): UserResource
    {
        $action->handle($user, $request->validated());

        return new UserResource($user->refresh());
    }

    /**
     * DELETE /api/v1/users/{user} — удаление (soft delete).
     */
    public function destroy(User $user, DeleteUserAction $action): Response
    {
        $action->handle($user);

        return response()->noContent();
    }

    /**
     * PUT /api/v1/users/{user}/role — назначить роль (одна на пользователя).
     */
    public function assignRole(AssignRoleRequest $request, User $user, AssignRoleAction $action): UserResource
    {
        return new UserResource($action->handle($user, $request->validated()));
    }
}
