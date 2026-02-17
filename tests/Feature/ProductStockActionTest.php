<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductStockActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user);
    }

    public function test_add_stock_action_updates_the_product(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        Livewire::test(ListProducts::class)
            ->callTableAction('add_stock', $product, data: [
                'quantity' => 5,
            ]);

        $this->assertSame(15, $product->fresh()->stock);
    }

    public function test_reduce_stock_action_updates_the_product(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        Livewire::test(ListProducts::class)
            ->callTableAction('reduce_stock', $product, data: [
                'quantity' => 4,
            ]);

        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_reduce_stock_action_fails_when_exceeding_available_stock(): void
    {
        $product = Product::factory()->create(['stock' => 2]);

        Livewire::test(ListProducts::class)
            ->callTableAction('reduce_stock', $product, data: [
                'quantity' => 3,
            ]);

        $this->assertSame(2, $product->fresh()->stock);
    }
}
