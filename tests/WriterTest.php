<?php

declare(strict_types=1);

namespace App\Tests;

use App\Storage\Reader;
use App\Storage\Writer;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class WriterTest extends TestCase
{
    private Writer $writer;

    protected function setUp(): void
    {
        $this->writer = new Writer();
    }

    public function testCreateThenReadThenUpdateThenDelete(): void
    {
        $key = 'test-writer-' . bin2hex(random_bytes(4));
        $reader = new Reader();

        $this->writer->create($key, 'first');
        self::assertSame('first', $reader->read($key));

        $this->writer->update($key, 'second');
        self::assertSame('second', $reader->read($key));

        $this->writer->delete($key);
        $this->expectException(RuntimeException::class);
        $reader->read($key);
    }

    public function testCreateThrowsWhenKeyAlreadyExists(): void
    {
        $key = 'test-writer-dup-' . bin2hex(random_bytes(4));
        $this->writer->create($key, 'first');

        try {
            $this->expectException(RuntimeException::class);
            $this->writer->create($key, 'second');
        } finally {
            $this->writer->delete($key);
        }
    }

    public function testUpdateThrowsWhenKeyDoesNotExist(): void
    {
        $this->expectException(RuntimeException::class);

        $this->writer->update('does-not-exist-' . bin2hex(random_bytes(4)), 'value');
    }
}
