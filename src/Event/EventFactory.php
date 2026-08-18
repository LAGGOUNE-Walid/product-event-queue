<?php

declare(strict_types=1);

namespace App\Event;

use InvalidArgumentException;

/** Reconstructs the typed Event a queue entry was written from. */
final class EventFactory
{
    /** @param array<string, string> $data */
    public static function fromArray(array $data): Event
    {
        return match ($data['type']) {
            'created' => new ProductCreated($data['id'], $data['name'], $data['price']),
            'updated' => new ProductUpdated($data['id'], $data['value']),
            'deleted' => new ProductDeleted($data['id']),
            default => throw new InvalidArgumentException('Unknown event type: ' . $data['type']),
        };
    }
}
