<?php

declare(strict_types=1);

namespace App\Product;

use App\Storage\Reader;
use App\Storage\Writer;
use InvalidArgumentException;
use RuntimeException;

final class ProductRepository
{
    public const string ID_PATTERN = '/^[A-Za-z0-9_-]+$/';

    public function __construct(
        private readonly Reader $reader,
        private readonly Writer $writer,
    ) {
    }

    public function find(string $id): ?Product
    {
        try {
            $data = $this->reader->read($this->key($id));
        } catch (RuntimeException) {
            return null;
        }

        return Product::fromArray(json_decode($data, true, flags: JSON_THROW_ON_ERROR));
    }

    public function create(Product $product): void
    {
        $this->writer->create($this->key($product->id), $this->encode($product));
    }

    public function update(Product $product): void
    {
        $this->writer->update($this->key($product->id), $this->encode($product));
    }

    public function delete(string $id): void
    {
        $this->writer->delete($this->key($id));
    }

    /** Rejects ids that could escape the storage directory (e.g. "/", ".."). */
    private function key(string $id): string
    {
        if (preg_match(self::ID_PATTERN, $id) !== 1) {
            throw new InvalidArgumentException('Invalid product id: ' . $id);
        }

        return 'product_' . $id;
    }

    private function encode(Product $product): string
    {
        return json_encode($product->toArray(), JSON_THROW_ON_ERROR);
    }
}
