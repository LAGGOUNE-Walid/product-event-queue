<?php

declare(strict_types=1);

namespace App\Event;

final class ProductCreated implements Event
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $price,
    ) {
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return ['type' => 'created', 'id' => $this->id, 'name' => $this->name, 'price' => $this->price];
    }
}
