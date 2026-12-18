<?php

namespace App\Http\Requests\Help;

use App\Models\HelpArticle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Обновление статьи помощи: частичное (PUT с только меняемыми полями).
 * Уникальность slug / context_key проверяется с исключением текущей записи.
 */
class UpdateHelpArticleRequest extends FormRequest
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
        $article = $this->route('helpArticle');
        $ignoreId = $article instanceof HelpArticle ? $article->id : null;

        return [
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('help_articles', 'slug')
                    ->whereNull('deleted_at')
                    ->ignore($ignoreId),
            ],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'content' => ['sometimes', 'required', 'string'],
            'context_key' => [
                'sometimes',
                'nullable',
                'string',
                'max:150',
                'regex:/^[A-Za-z0-9._\-]+$/',
                Rule::unique('help_articles', 'context_key')
                    ->whereNull('deleted_at')
                    ->ignore($ignoreId),
            ],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_published' => ['sometimes', 'boolean'],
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
