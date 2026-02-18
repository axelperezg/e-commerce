<?php

namespace Tests\Feature\Actions;

use App\Actions\CancelOrderAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancelOrderActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sets_the_order_status_to_cancelled(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Confirmed]);

        (new CancelOrderAction)->execute($order);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_it_restores_stock_for_each_order_item(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $order = Order::factory()->create(['status' => OrderStatus::Confirmed]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        (new CancelOrderAction)->execute($order);

        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_it_restores_stock_for_multiple_items(): void
    {
        $productA = Product::factory()->create(['stock' => 10]);
        $productB = Product::factory()->create(['stock' => 2]);
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $productA->id,
            'quantity' => 4,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $productB->id,
            'quantity' => 1,
        ]);

        (new CancelOrderAction)->execute($order);

        $this->assertSame(14, $productA->fresh()->stock);
        $this->assertSame(3, $productB->fresh()->stock);
    }
}
