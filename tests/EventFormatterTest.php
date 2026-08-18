<?php

declare(strict_types=1);

namespace App\Tests;

use App\Event\Event;
use App\Event\EventFormatter;
use App\Event\ProductCreated;
use App\Event\ProductDeleted;
use App\Event\ProductUpdated;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EventFormatterTest extends TestCase
{
    private EventFormatter $formatter;

    protected function setUp(): void
    {
        $this->formatter = new EventFormatter();
    }

    public function testFormatsCreatedEvent(): void
    {
        $message = $this->formatter->format(new ProductCreated('42', 'Staubsauger', '100,00'));

        self::assertSame('Product created: 42 Staubsauger 100,00', $message);
    }

    public function testFormatsUpdatedEvent(): void
    {
        $message = $this->formatter->format(new ProductUpdated('42', '150,00'));

        self::assertSame('Product updated: 150,00', $message);
    }

    public function testFormatsDeletedEvent(): void
    {
        $message = $this->formatter->format(new ProductDeleted('42'));

        self::assertSame('Product deleted: 42', $message);
    }

    public function testThrowsForUnrecognisedEventImplementation(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->formatter->format(new class implements Event {
            /** @return array<string, string> */
            public function toArray(): array
            {
                return ['type' => 'unknown'];
            }
        });
    }
}
