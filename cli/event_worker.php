<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Event\EventFormatter;
use App\Event\EventQueue;
use App\Storage\Reader;
use App\Storage\StreamWriter;

$queue = new EventQueue(new Reader(), new StreamWriter());
$formatter = new EventFormatter();

foreach ($queue->popAll() as $event) {
    echo $formatter->format($event) . PHP_EOL;
}
