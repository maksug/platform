<?php

namespace App\Http\Resources;

use App\Data\MenuNodeData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Узел дерева меню (DTO `MenuNodeData`).
 */
class MenuNodeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var MenuNodeData $node */
        $node = $this->resource;

        return $node->toResponse();
    }
}
