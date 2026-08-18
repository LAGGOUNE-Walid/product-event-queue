<?php

declare(strict_types=1);

namespace App\Event;

final class ProductUpdated implements Event
{
    public function __construct(
        public readonly string $id,
        public readonly string $value,
    ) {
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return ['type' => 'updated', 'id' => $this->id, 'value' => $this->value];
    }
}
