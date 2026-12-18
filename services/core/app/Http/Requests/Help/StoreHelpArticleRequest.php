<?php

namespace App\Http\Requests\Help;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Создание статьи помощи. slug уникален среди непомеченных удалёнными;
 * context_key (если задан) уникален там же и связывает статью с элементом UI.
 */
class StoreHelpArticleRequest extends FormRequest
{
    /**
     * Доступ ограничивает middleware маршрута (`permission:help.manage`).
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
            'slug' => [
                'required',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('help_articles', 'slug')->whereNull('deleted_at'),
            ],
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string'],
            'context_key' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[A-Za-z0-9._\-]+$/',
                Rule::unique('help_articles', 'context_key')->whereNull('deleted_at'),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => __('api.help.slug_format'),
            'slug.unique' => __('api.help.slug_taken'),
            'context_key.regex' => __('api.help.context_format'),
            'context_key.unique' => __('api.help.context_taken'),
        ];
    }
}
