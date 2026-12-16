<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Блокировка / разблокировка учётной записи.
 *
 * Доступ ограничивает middleware маршрута (`role:admin`), поэтому authorize()
 * всегда true: не-админ не доходит до валидации и получает 403 от middleware.
 */
class SetUserBlockRequest extends FormRequest
{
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
            // `required` пропускает false: снять блокировку — тоже значение.
            'blocked' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'blocked.required' => __('api.user.block_required'),
            'blocked.boolean' => __('api.user.block_required'),
        ];
    }
}
