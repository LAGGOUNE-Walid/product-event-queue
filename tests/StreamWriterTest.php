<?php

declare(strict_types=1);

namespace App\Tests;

use App\Storage\StreamWriter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class StreamWriterTest extends TestCase
{
    private const string STORAGE_PATH = __DIR__ . '/../storage/';

    private StreamWriter $writer;

    protected function setUp(): void
    {
        $this->writer = new StreamWriter();
    }

    public function testOpenThenRepeatedWritesThenClose(): void
    {
        $key = 'test-stream-' . bin2hex(random_bytes(4));
        $handle = $this->writer->open($key);

        $handle->write('1');
        $handle->write('22');
        $handle->write('3');
        $handle->close();

        self::assertSame('3', file_get_contents(self::STORAGE_PATH . $key));

        $this->writer->delete($key);
    }

    public function testCreateThrowsWhenKeyAlreadyExists(): void
    {
        $key = 'test-stream-dup-' . bin2hex(random_bytes(4));
        $this->writer->create($key, 'first');

        try {
            $this->expectException(RuntimeException::class);
            $this->writer->create($key, 'second');
        } finally {
            $this->writer->delete($key);
        }
    }

    /** fopen() on a directory reliably fails, unlike chmod-based permission tricks. */
    public function testOpenThrowsWhenPathCannotBeOpened(): void
    {
        $key = 'test-stream-dir-' . bin2hex(random_bytes(4));
        mkdir(self::STORAGE_PATH . $key);

        try {
            $this->expectException(RuntimeException::class);
            $this->writer->open($key);
        } finally {
            rmdir(self::STORAGE_PATH . $key);
        }
    }
}
