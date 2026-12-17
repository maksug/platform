<?php

namespace App\Http\Resources;

use App\Models\MenuItem;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var MenuItem $item */
        $item = $this->resource;

        return [
            'id' => $item->id,
            'parent_id' => $item->parent_id,
            'label' => $item->label,
            'icon' => $item->icon,
            'route_name' => $item->route_name,
            'url' => $item->url,
            'sort_order' => $item->sort_order,
            'permission' => $item->permission,
            'requires_auth' => $item->requires_auth,
            'created_at' => $this->toIso8601($item->created_at),
            'updated_at' => $this->toIso8601($item->updated_at),
        ];
    }

    private function toIso8601(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface
            ? $value->format(DATE_ATOM)
            : null;
    }
}
