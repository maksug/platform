<?php

namespace App\Data;

/**
 * DTO: узел дерева меню (рекурсивно).
 *
 * @phpstan-type MenuNodeArray array<string, mixed>
 */
final readonly class MenuNodeData
{
    /**
     * @param  list<MenuNodeData>  $children
     */
    public function __construct(
        public int $id,
        public string $label,
        public ?string $icon,
        public ?string $routeName,
        public ?string $url,
        public ?string $permission,
        public bool $requiresAuth,
        public array $children = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toResponse(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'icon' => $this->icon,
            'route_name' => $this->routeName,
            'url' => $this->url,
            'permission' => $this->permission,
            'requires_auth' => $this->requiresAuth,
            'children' => array_map(
                static fn (self $child): array => $child->toResponse(),
                $this->children,
            ),
        ];
    }
}
