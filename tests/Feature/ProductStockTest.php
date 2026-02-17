<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_stock_increases_stock_correctly(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $product->addStock(5);

        $this->assertSame(15, $product->getStock());
    }

    public function test_reduce_stock_decreases_stock_correctly(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $product->reduceStock(4);

        $this->assertSame(6, $product->getStock());
    }

    public function test_reduce_stock_throws_exception_when_quantity_exceeds_stock(): void
    {
        $product = Product::factory()->create(['stock' => 3]);

        $this->expectException(InsufficientStockException::class);

        $product->reduceStock(4);
    }

    public function test_reduce_stock_throws_exception_when_stock_is_zero(): void
    {
        $product = Product::factory()->create(['stock' => 0]);

        $this->expectException(InsufficientStockException::class);

        $product->reduceStock(1);
    }

    public function test_in_stock_returns_correct_boolean(): void
    {
        $inStockProduct = Product::factory()->create(['stock' => 1]);
        $outOfStockProduct = Product::factory()->create(['stock' => 0]);

        $this->assertTrue($inStockProduct->inStock());
        $this->assertFalse($outOfStockProduct->inStock());
    }

    public function test_has_stock_returns_correct_boolean(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->assertTrue($product->hasStock(10));
        $this->assertTrue($product->hasStock(5));
        $this->assertFalse($product->hasStock(11));
    }

    public function test_add_stock_rejects_zero_or_negative_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        try {
            $product->addStock(0);
            $this->fail('Expected InvalidArgumentException for zero quantity.');
        } catch (\InvalidArgumentException) {
            $this->assertSame(10, $product->fresh()->stock);
        }

        try {
            $product->addStock(-1);
            $this->fail('Expected InvalidArgumentException for negative quantity.');
        } catch (\InvalidArgumentException) {
            $this->assertSame(10, $product->fresh()->stock);
        }
    }
}
