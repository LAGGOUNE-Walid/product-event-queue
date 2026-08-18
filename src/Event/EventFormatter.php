<?php

declare(strict_types=1);

namespace App\Event;

use InvalidArgumentException;

final class EventFormatter
{
    public function format(Event $event): string
    {
        return match (true) {
            $event instanceof ProductCreated => sprintf(
                'Product created: %s %s %s',
                $event->id,
                $event->name,
                $event->price,
            ),
            $event instanceof ProductUpdated => sprintf('Product updated: %s', $event->value),
            $event instanceof ProductDeleted => sprintf('Product deleted: %s', $event->id),
            default => throw new InvalidArgumentException('Unknown event type: ' . $event::class),
        };
    }
}
