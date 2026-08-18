<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Event\EventQueue;
use App\Event\ProductCreated;
use App\Product\Product;
use App\Product\ProductRepository;
use App\Storage\Reader;
use App\Storage\StreamWriter;
use App\Storage\Writer;

$args = $_SERVER['argv'];

if (count($args) !== 4) {
    fwrite(STDERR, 'Usage: product_create.php <id> <name> <price>' . PHP_EOL);
    exit(1);
}

[, $id, $name, $price] = $args;

if (preg_match(ProductRepository::ID_PATTERN, $id) !== 1) {
    fwrite(STDERR, 'Invalid product id: ' . $id . PHP_EOL);
    exit(1);
}

$repository = new ProductRepository(new Reader(), new Writer());
$queue = new EventQueue(new Reader(), new StreamWriter());

$product = new Product($id, $name, $price);
$repository->create($product);

$queue->push(new ProductCreated($product->id, $product->name, $product->price));
