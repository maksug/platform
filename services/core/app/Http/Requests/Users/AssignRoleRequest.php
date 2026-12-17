<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Назначение роли. Одна роль на пользователя, поэтому приходит имя
 * одной роли, а не набор: новая роль заменяет текущую.
 */
class AssignRoleRequest extends FormRequest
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
            'role' => [
                'required',
                'string',
                Rule::exists('roles', 'name')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => __('api.role.required'),
            'role.exists' => __('api.role.not_found'),
        ];
    }
}
