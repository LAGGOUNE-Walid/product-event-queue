<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;

use function fclose;
use function file_exists;
use function file_put_contents;
use function flock;
use function fopen;
use function unlink;

/** Writer-compatible alternative whose open() returns a handle for repeated locked reads/writes to one key. */
final class StreamWriter
{
    private const string STORAGE_PATH = __DIR__ . '/../../storage/';

    public function create(string $key, string $value): void
    {
        $fileName = $this->fileName($key);

        if (file_exists($fileName) === true) {
            throw new RuntimeException('File with key already exists: ' . $key);
        }

        file_put_contents($fileName, $value);
    }

    public function delete(string $key): void
    {
        unlink($this->fileName($key));
    }

    /** Blocks until an exclusive lock on $key is held; caller must close() the handle to release it. */
    public function open(string $key): StreamHandle
    {
        $handle = fopen($this->fileName($key), 'c+');

        if ($handle === false) {
            throw new RuntimeException('Could not open file for key: ' . $key);
        }

        if (flock($handle, LOCK_EX) === false) {
            fclose($handle);

            throw new RuntimeException('Could not lock file for key: ' . $key);
        }

        return new StreamHandle($handle);
    }

    private function fileName(string $key): string
    {
        return self::STORAGE_PATH . $key;
    }
}
