<?php

declare(strict_types=1);

namespace App\Product;

final class Product
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $price,
    ) {
    }

    /** @param array<string, string> $data */
    public static function fromArray(array $data): self
    {
        return new self($data['id'], $data['name'], $data['price']);
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
        ];
    }
}
