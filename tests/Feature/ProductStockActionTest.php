<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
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
            ->callAction(TestAction::make('add_stock')->table($product), data: [
                'quantity' => 5,
            ]);

        $this->assertSame(15, $product->fresh()->stock);
    }

    public function test_reduce_stock_action_updates_the_product(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        Livewire::test(ListProducts::class)
            ->callAction(TestAction::make('reduce_stock')->table($product), data: [
                'quantity' => 4,
            ]);

        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_reduce_stock_action_fails_when_exceeding_available_stock(): void
    {
        $product = Product::factory()->create(['stock' => 2]);

        Livewire::test(ListProducts::class)
            ->callAction(TestAction::make('reduce_stock')->table($product), data: [
                'quantity' => 3,
            ]);

        $this->assertSame(2, $product->fresh()->stock);
    }
}
