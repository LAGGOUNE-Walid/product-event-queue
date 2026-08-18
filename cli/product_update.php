<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Event\EventQueue;
use App\Event\ProductUpdated;
use App\Product\Product;
use App\Product\ProductRepository;
use App\Storage\Reader;
use App\Storage\StreamWriter;
use App\Storage\Writer;

$args = $_SERVER['argv'];

if (count($args) !== 4) {
    fwrite(STDERR, 'Usage: product_update.php <id> <name> <price>' . PHP_EOL);
    exit(1);
}

[, $id, $name, $price] = $args;

if (preg_match(ProductRepository::ID_PATTERN, $id) !== 1) {
    fwrite(STDERR, 'Invalid product id: ' . $id . PHP_EOL);
    exit(1);
}

$repository = new ProductRepository(new Reader(), new Writer());
$queue = new EventQueue(new Reader(), new StreamWriter());

$existing = $repository->find($id);

if ($existing === null) {
    fwrite(STDERR, 'Product does not exist: ' . $id . PHP_EOL);
    exit(1);
}

$updated = new Product($id, $name, $price);
$repository->update($updated);

// Spec guarantees only one field changes per update; report that field's new value.
if ($existing->name !== $updated->name) {
    $queue->push(new ProductUpdated($id, $updated->name));
} elseif ($existing->price !== $updated->price) {
    $queue->push(new ProductUpdated($id, $updated->price));
}
