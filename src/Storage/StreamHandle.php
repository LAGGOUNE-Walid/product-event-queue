<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

use function fclose;
use function flock;
use function ftell;
use function ftruncate;
use function fwrite;
use function rewind;
use function stream_get_contents;

/** A key opened and exclusively locked via StreamWriter::open(). */
final class StreamHandle
{
    /** @param resource $handle */
    public function __construct(private readonly mixed $handle)
    {
    }

    public function read(): string
    {
        rewind($this->handle);
        $data = stream_get_contents($this->handle);

        return $data === false ? '' : $data;
    }

    public function write(string $value): void
    {
        rewind($this->handle);
        fwrite($this->handle, $value);

        $length = ftell($this->handle);

        if ($length === false || $length < 0) {
            throw new RuntimeException('Could not determine stream position after write.');
        }

        ftruncate($this->handle, $length);
    }

    public function close(): void
    {
        flock($this->handle, LOCK_UN);
        fclose($this->handle);
    }
}
