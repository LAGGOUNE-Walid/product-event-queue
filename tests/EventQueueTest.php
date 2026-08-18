<?php

declare(strict_types=1);

namespace App\Tests;

use App\Event\Event;
use App\Event\EventQueue;
use App\Event\ProductCreated;
use App\Event\ProductDeleted;
use App\Storage\Reader;
use App\Storage\StreamWriter;
use PHPUnit\Framework\TestCase;

final class EventQueueTest extends TestCase
{
    // Mirrors EventQueue's private counter keys so resetCounters() can clear them.
    private const string NEXT_ID_KEY = 'event_next_id';
    private const string READ_CURSOR_KEY = 'event_read_cursor';

    private EventQueue $queue;

    protected function setUp(): void
    {
        $this->queue = new EventQueue(new Reader(), new StreamWriter());
        $this->resetCounters();
        $this->drain();
    }

    protected function tearDown(): void
    {
        $this->drain();
        $this->resetCounters();
    }

    /** @return array<int, Event> */
    private function drain(): array
    {
        return iterator_to_array($this->queue->popAll());
    }

    private function resetCounters(): void
    {
        $reader = new Reader();
        $writer = new StreamWriter();

        foreach ([self::NEXT_ID_KEY, self::READ_CURSOR_KEY] as $key) {
            try {
                $reader->read($key);
            } catch (\RuntimeException) {
                continue;
            }

            $writer->delete($key);
        }
    }

    public function testPopAllOnEmptyQueueReturnsEmptyArray(): void
    {
        self::assertSame([], $this->drain());
    }

    public function testPushAndPopAllPreservesOrder(): void
    {
        $this->queue->push(new ProductCreated('1', 'Toaster', '20,00'));
        $this->queue->push(new ProductDeleted('1'));

        self::assertEquals(
            [
                new ProductCreated('1', 'Toaster', '20,00'),
                new ProductDeleted('1'),
            ],
            $this->drain(),
        );
    }

    public function testPopAllDrainsTheQueue(): void
    {
        $this->queue->push(new ProductCreated('1', 'Toaster', '20,00'));
        $this->drain();

        self::assertSame([], $this->drain());
    }

    public function testPushIsIndependentOfExistingQueueDepth(): void
    {
        // push() should stay O(1) regardless of how deep the queue already is.
        for ($i = 0; $i < 50; $i++) {
            $this->queue->push(new ProductCreated((string) $i, 'Toaster', '20,00'));
        }

        $events = $this->drain();

        self::assertCount(50, $events);
        self::assertEquals(new ProductCreated('0', 'Toaster', '20,00'), $events[0]);
        self::assertEquals(new ProductCreated('49', 'Toaster', '20,00'), $events[49]);
    }

    /**
     * Simulates a crash while the consumer is still handling a yielded event: break
     * out of the foreach before the generator resumes past the yield. Because the
     * cursor/delete only happen after control returns to the generator, the event
     * that was "in flight" must not be lost — it has to come back on the next drain.
     */
    public function testBreakingMidDrainResumesUnhandledEventOnNextDrain(): void
    {
        $this->queue->push(new ProductCreated('1', 'Toaster', '20,00'));
        $this->queue->push(new ProductCreated('2', 'Toaster', '20,00'));

        foreach ($this->queue->popAll() as $event) {
            self::assertEquals(new ProductCreated('1', 'Toaster', '20,00'), $event);
            break;
        }

        self::assertEquals(
            [
                new ProductCreated('1', 'Toaster', '20,00'),
                new ProductCreated('2', 'Toaster', '20,00'),
            ],
            $this->drain(),
        );
    }
}
