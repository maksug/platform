<?php

namespace App\Http\Resources;

use App\Models\Role;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $this->toIso8601($user->email_verified_at),
            // Одна роль на пользователя: имя единственной записи из model_has_roles.
            'role' => $this->roleName($user),
            // Права из роли (spatie): по ним фронт строит меню и скрывает кнопки.
            'permissions' => $this->permissionNames($user),
            // Блокировка наложена админом: вход запрещён, сессии отозваны.
            'blocked' => $user->isBlocked(),
            'created_at' => $this->toIso8601($user->created_at),
            'updated_at' => $this->toIso8601($user->updated_at),
        ];
    }

    private function roleName(User $user): ?string
    {
        $role = $user->relationLoaded('roles')
            ? $user->roles->first()
            : $user->roles()->first();

        return $role instanceof Role ? $role->name : null;
    }

    /**
     * Имена прав пользователя (из его единственной роли), отсортированные:
     * порядок в ответе стабилен, фронту не нужно пересортировывать.
     *
     * @return list<string>
     */
    private function permissionNames(User $user): array
    {
        /** @var list<string> $names */
        $names = $user->getAllPermissions()
            ->pluck('name')
            ->sort()
            ->values()
            ->all();

        return $names;
    }

    private function toIso8601(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface
            ? $value->format(DATE_ATOM)
            : null;
    }
}
