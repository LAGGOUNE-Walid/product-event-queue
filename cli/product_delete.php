<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Event\EventQueue;
use App\Event\ProductDeleted;
use App\Product\ProductRepository;
use App\Storage\Reader;
use App\Storage\StreamWriter;
use App\Storage\Writer;

$args = $_SERVER['argv'];

if (count($args) !== 2) {
    fwrite(STDERR, 'Usage: product_delete.php <id>' . PHP_EOL);
    exit(1);
}

[, $id] = $args;

if (preg_match(ProductRepository::ID_PATTERN, $id) !== 1) {
    fwrite(STDERR, 'Invalid product id: ' . $id . PHP_EOL);
    exit(1);
}

$repository = new ProductRepository(new Reader(), new Writer());
$queue = new EventQueue(new Reader(), new StreamWriter());

if ($repository->find($id) === null) {
    fwrite(STDERR, 'Product does not exist: ' . $id . PHP_EOL);
    exit(1);
}

$repository->delete($id);

$queue->push(new ProductDeleted($id));
