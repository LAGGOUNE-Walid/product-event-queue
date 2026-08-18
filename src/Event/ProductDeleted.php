<?php

declare(strict_types=1);

namespace App\Event;

final class ProductDeleted implements Event
{
    public function __construct(
        public readonly string $id,
    ) {
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return ['type' => 'deleted', 'id' => $this->id];
    }
}
