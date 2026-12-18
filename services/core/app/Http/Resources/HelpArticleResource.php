<?php

namespace App\Http\Resources;

use App\Models\HelpArticle;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Полное представление статьи помощи, включая тело (content) в Markdown.
 */
class HelpArticleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var HelpArticle $article */
        $article = $this->resource;

        return [
            'id' => $article->id,
            'slug' => $article->slug,
            'title' => $article->title,
            'content' => $article->content,
            'context_key' => $article->context_key,
            'sort_order' => $article->sort_order,
            'is_published' => $article->is_published,
            'created_at' => $this->toIso8601($article->created_at),
            'updated_at' => $this->toIso8601($article->updated_at),
        ];
    }

    private function toIso8601(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface
            ? $value->format(DATE_ATOM)
            : null;
    }
}
