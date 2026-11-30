<?php

namespace App\DTOs;

use Illuminate\Support\Str;

class CategoryData
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $slug,
        public readonly ?string $description,
        public readonly int $min_stock = 10,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            slug: !empty($data['slug']) ? $data['slug'] : Str::slug($data['name']),
            description: empty($data['description']) ? null : $data['description'],
            min_stock: (int) ($data['min_stock'] ?? 10),
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'min_stock' => $this->min_stock,
        ];
    }
}
