<?php

declare(strict_types=1);

namespace App\Tests;

use App\Product\Product;
use App\Product\ProductRepository;
use App\Storage\Reader;
use App\Storage\Writer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ProductRepositoryTest extends TestCase
{
    private ProductRepository $repository;
    private string $testId = 'test-product-repo';

    protected function setUp(): void
    {
        $this->repository = new ProductRepository(new Reader(), new Writer());
        $this->cleanup();
    }

    protected function tearDown(): void
    {
        $this->cleanup();
    }

    private function cleanup(): void
    {
        try {
            $this->repository->delete($this->testId);
        } catch (Throwable) {
        }
    }

    public function testFindReturnsNullForMissingProduct(): void
    {
        self::assertNull($this->repository->find('does-not-exist'));
    }

    public function testCreateAndFindRoundTrip(): void
    {
        $product = new Product($this->testId, 'Toaster', '20,00');
        $this->repository->create($product);

        $found = $this->repository->find($this->testId);

        self::assertNotNull($found);
        self::assertSame($product->toArray(), $found->toArray());
    }

    public function testUpdateOverwritesStoredProduct(): void
    {
        $this->repository->create(new Product($this->testId, 'Toaster', '20,00'));
        $this->repository->update(new Product($this->testId, 'Toaster Pro', '20,00'));

        $found = $this->repository->find($this->testId);

        self::assertNotNull($found);
        self::assertSame('Toaster Pro', $found->name);
        self::assertSame('20,00', $found->price);
    }

    public function testDeleteRemovesProduct(): void
    {
        $this->repository->create(new Product($this->testId, 'Toaster', '20,00'));
        $this->repository->delete($this->testId);

        self::assertNull($this->repository->find($this->testId));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pathTraversalIdProvider(): iterable
    {
        yield 'parent directory traversal' => ['../../etc/passwd'];
        yield 'absolute-looking path' => ['/etc/passwd'];
        yield 'embedded slash' => ['42/evil'];
        yield 'empty id' => [''];
    }

    #[DataProvider('pathTraversalIdProvider')]
    public function testFindRejectsIdsThatCouldEscapeStorageDirectory(string $maliciousId): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->repository->find($maliciousId);
    }

    #[DataProvider('pathTraversalIdProvider')]
    public function testCreateRejectsIdsThatCouldEscapeStorageDirectory(string $maliciousId): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->repository->create(new Product($maliciousId, 'X', '1,00'));
    }

    #[DataProvider('pathTraversalIdProvider')]
    public function testDeleteRejectsIdsThatCouldEscapeStorageDirectory(string $maliciousId): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->repository->delete($maliciousId);
    }
}
