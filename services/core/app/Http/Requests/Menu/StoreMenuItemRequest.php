<?php

namespace App\Http\Requests\Menu;

use App\Support\Auth\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Создание пункта меню. Ровно одно из route_name / url (оба null —
 * группа-разделитель); parent_id обязателен быть существующим пунктом.
 */
class StoreMenuItemRequest extends FormRequest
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
                'nullable',
                'integer',
                'min:1',
                Rule::exists('menu_items', 'id')->whereNull('deleted_at'),
            ],
            'label' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:100'],
            'route_name' => ['nullable', 'string', 'max:100', 'prohibits:url'],
            'url' => ['nullable', 'string', 'url', 'max:2048', 'prohibits:route_name'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'permission' => [
                'nullable',
                'string',
                Rule::in(Permission::values()),
                Rule::exists('permissions', 'name')->whereNull('deleted_at'),
            ],
            'requires_auth' => ['boolean'],
        ];
    }
}
