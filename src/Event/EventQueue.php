<?php

declare(strict_types=1);

namespace App\Event;

use App\Storage\Reader;
use App\Storage\StreamWriter;
use RuntimeException;

final class EventQueue
{
    private const string EVENT_KEY_PREFIX = 'event_';
    private const string NEXT_ID_KEY = 'event_next_id';
    private const string READ_CURSOR_KEY = 'event_read_cursor';

    public function __construct(
        private readonly Reader $reader,
        private readonly StreamWriter $writer,
    ) {
    }

    /** O(1) regardless of queue depth; the held lock on NEXT_ID_KEY serializes concurrent pushes. */
    public function push(Event $event): void
    {
        $handle = $this->writer->open(self::NEXT_ID_KEY);

        try {
            $raw = $handle->read();
            $id = $raw === '' ? 0 : (int) $raw;

            $this->writer->create(self::EVENT_KEY_PREFIX . $id, json_encode($event->toArray(), JSON_THROW_ON_ERROR));

            $handle->write((string) ($id + 1));
        } finally {
            $handle->close();
        }
    }

    /**
     * Streams events in FIFO order. Cursor/delete happen only after the consumer's
     * foreach body returns, so a crash mid-handling reprocesses the event on the next
     * drain rather than losing it (at-least-once). The held lock on READ_CURSOR_KEY
     * also serializes concurrent drains.
     *
     * @return iterable<int, Event>
     */
    public function popAll(): iterable
    {
        $cursorPeek = $this->readCounter(self::READ_CURSOR_KEY) ?? 0;
        $nextIdPeek = $this->readCounter(self::NEXT_ID_KEY) ?? 0;

        if ($cursorPeek >= $nextIdPeek) {
            return;
        }

        $cursorHandle = $this->writer->open(self::READ_CURSOR_KEY);

        try {
            $raw = $cursorHandle->read();
            $cursor = $raw === '' ? 0 : (int) $raw;
            $nextId = $this->readCounter(self::NEXT_ID_KEY) ?? 0;

            while ($cursor < $nextId) {
                $key = self::EVENT_KEY_PREFIX . $cursor;
                $data = $this->reader->read($key);

                yield EventFactory::fromArray(json_decode($data, true, flags: JSON_THROW_ON_ERROR));

                $cursor++;
                $cursorHandle->write((string) $cursor);
                $this->writer->delete($key);
            }
        } finally {
            $cursorHandle->close();
        }
    }

    private function readCounter(string $key): ?int
    {
        try {
            return (int) $this->reader->read($key);
        } catch (RuntimeException) {
            return null;
        }
    }
}
