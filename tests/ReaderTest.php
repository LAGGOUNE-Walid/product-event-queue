<?php

declare(strict_types=1);

namespace App\Tests;

use App\Storage\Reader;
use App\Storage\Writer;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ReaderTest extends TestCase
{
    private Reader $reader;

    protected function setUp(): void
    {
        $this->reader = new Reader();
    }

    public function testReadReturnsStoredValue(): void
    {
        $key = 'test-reader-' . bin2hex(random_bytes(4));
        (new Writer())->create($key, 'hello');

        self::assertSame('hello', $this->reader->read($key));

        (new Writer())->delete($key);
    }

    public function testReadThrowsWhenKeyDoesNotExist(): void
    {
        $this->expectException(RuntimeException::class);

        $this->reader->read('does-not-exist-' . bin2hex(random_bytes(4)));
    }
}
