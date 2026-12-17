<?php

namespace App\Http\Requests\Roles;

use App\Support\Auth\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Замена набора прав роли. Пустой массив — снять все права.
 */
class UpdateRolePermissionsRequest extends FormRequest
{
    /**
     * Доступ ограничивает middleware маршрута (`permission:roles.manage`),
     * поэтому authorize() не дублирует проверку роли.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['present', 'array'],
            'permissions.*' => [
                'string',
                'distinct',
                Rule::in(Permission::values()),
                Rule::exists('permissions', 'name')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'permissions.present' => __('api.permission.required'),
            'permissions.*.in' => __('api.permission.unknown'),
        ];
    }
}
