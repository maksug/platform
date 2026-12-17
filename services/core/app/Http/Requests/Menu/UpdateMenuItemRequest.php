<?php

namespace App\Http\Requests\Menu;

use App\Support\Auth\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Обновление пункта меню: частичное (PUT с только меняемыми полями).
 */
class UpdateMenuItemRequest extends FormRequest
{
    /**
     * Доступ ограничивает middleware маршрута (`permission:menu.manage`).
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
            'parent_id' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
                Rule::exists('menu_items', 'id')->whereNull('deleted_at'),
            ],
            'label' => ['sometimes', 'required', 'string', 'max:100'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:100'],
            'route_name' => ['sometimes', 'nullable', 'string', 'max:100', 'prohibits:url'],
            'url' => ['sometimes', 'nullable', 'string', 'url', 'max:2048', 'prohibits:route_name'],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'permission' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(Permission::values()),
                Rule::exists('permissions', 'name')->whereNull('deleted_at'),
            ],
            'requires_auth' => ['sometimes', 'boolean'],
        ];
    }
}
