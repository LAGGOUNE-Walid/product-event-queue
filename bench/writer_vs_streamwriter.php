<?php declare(strict_types=1);

/**
 * Benchmarks repeated writes to the same key: Writer (fresh open/write/close per
 * call) vs StreamWriter (one open, N in-place writes, one close).
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Storage\StreamWriter;
use App\Storage\Writer;

const STORAGE_DIR = __DIR__ . '/../storage/';

function benchWriter(int $iterations): float
{
    $key = 'bench_writer_' . bin2hex(random_bytes(4));
    $writer = new Writer();
    $writer->create($key, '0');

    $start = microtime(true);
    for ($i = 1; $i <= $iterations; $i++) {
        $writer->update($key, (string) $i);
    }
    $elapsed = microtime(true) - $start;

    unlink(STORAGE_DIR . $key);

    return $elapsed;
}

function benchStreamWriter(int $iterations): float
{
    $key = 'bench_stream_' . bin2hex(random_bytes(4));
    $handle = (new StreamWriter())->open($key);

    $start = microtime(true);
    for ($i = 1; $i <= $iterations; $i++) {
        $handle->write((string) $i);
    }
    $elapsed = microtime(true) - $start;

    $handle->close();
    unlink(STORAGE_DIR . $key);

    return $elapsed;
}

$iterations = 10000;

// Warm up (opcache, filesystem cache) so the first real measurement isn't skewed.
benchWriter(200);
benchStreamWriter(200);

$writerTime = benchWriter($iterations);
$streamTime = benchStreamWriter($iterations);

printf('Repeated writes to one key: %d%s', $iterations, PHP_EOL);
printf(
    'Writer        (open+write+close per call): %8.2f ms  (%6.3f µs/write)%s',
    $writerTime * 1000,
    ($writerTime / $iterations) * 1e6,
    PHP_EOL,
);
printf(
    'StreamWriter  (one open, in-place writes):  %8.2f ms  (%6.3f µs/write)%s',
    $streamTime * 1000,
    ($streamTime / $iterations) * 1e6,
    PHP_EOL,
);
printf('Speedup: %.2fx%s', $writerTime / $streamTime, PHP_EOL);
