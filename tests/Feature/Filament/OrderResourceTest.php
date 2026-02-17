<?php

namespace Tests\Feature\Filament;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_can_list_orders(): void
    {
        $customer = Customer::factory()->create();
        $orders = Order::factory()->count(3)->create(['customer_id' => $customer->id]);

        Livewire::test(ListOrders::class)
            ->assertOk()
            ->assertCanSeeTableRecords($orders);
    }

    public function test_can_render_create_order_page(): void
    {
        Livewire::test(CreateOrder::class)
            ->assertOk();
    }

    public function test_can_render_edit_order_page(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $customer->id]);

        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->assertOk();
    }

    public function test_pendiente_tab_shows_pending_confirmed_and_shipped_orders(): void
    {
        $customer = Customer::factory()->create();

        $pending = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Pending]);
        $confirmed = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Confirmed]);
        $shipped = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Shipped]);
        $delivered = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Delivered]);
        $cancelled = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Cancelled]);

        Livewire::test(ListOrders::class)
            ->set('activeTab', 'pendiente')
            ->assertCanSeeTableRecords([$pending, $confirmed, $shipped])
            ->assertCanNotSeeTableRecords([$delivered, $cancelled]);
    }

    public function test_entregada_tab_shows_only_delivered_orders(): void
    {
        $customer = Customer::factory()->create();

        $pending = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Pending]);
        $delivered = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Delivered]);
        $cancelled = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Cancelled]);

        Livewire::test(ListOrders::class)
            ->set('activeTab', 'entregada')
            ->assertCanSeeTableRecords([$delivered])
            ->assertCanNotSeeTableRecords([$pending, $cancelled]);
    }

    public function test_cancelada_tab_shows_only_cancelled_orders(): void
    {
        $customer = Customer::factory()->create();

        $pending = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Pending]);
        $delivered = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Delivered]);
        $cancelled = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Cancelled]);

        Livewire::test(ListOrders::class)
            ->set('activeTab', 'cancelada')
            ->assertCanSeeTableRecords([$cancelled])
            ->assertCanNotSeeTableRecords([$pending, $delivered]);
    }

    public function test_pending_order_shows_confirm_and_cancel_actions_only(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Pending]);

        Livewire::test(ListOrders::class)
            ->assertActionVisible(TestAction::make('confirm')->table($order))
            ->assertActionVisible(TestAction::make('cancel')->table($order))
            ->assertActionHidden(TestAction::make('ship')->table($order))
            ->assertActionHidden(TestAction::make('deliver')->table($order));
    }

    public function test_shipped_order_shows_deliver_action_only(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Shipped]);

        Livewire::test(ListOrders::class)
            ->assertActionVisible(TestAction::make('deliver')->table($order))
            ->assertActionHidden(TestAction::make('confirm')->table($order))
            ->assertActionHidden(TestAction::make('ship')->table($order))
            ->assertActionHidden(TestAction::make('cancel')->table($order));
    }

    public function test_confirm_action_transitions_pending_order_to_confirmed(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Pending]);

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('confirm')->table($order))
            ->assertNotified();

        $this->assertDatabaseHas(Order::class, [
            'id' => $order->id,
            'status' => OrderStatus::Confirmed->value,
        ]);
    }

    public function test_cancel_action_on_pending_order_restores_product_stock(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('cancel')->table($order))
            ->assertNotified();

        $this->assertDatabaseHas(Order::class, ['id' => $order->id, 'status' => OrderStatus::Cancelled->value]);
        $this->assertDatabaseHas(Product::class, ['id' => $product->id, 'stock' => 13]);
    }

    public function test_cancel_action_on_confirmed_order_restores_product_stock(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $order = Order::factory()->create(['status' => OrderStatus::Confirmed]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('cancel')->table($order))
            ->assertNotified();

        $this->assertDatabaseHas(Order::class, ['id' => $order->id, 'status' => OrderStatus::Cancelled->value]);
        $this->assertDatabaseHas(Product::class, ['id' => $product->id, 'stock' => 7]);
    }

    public function test_cancel_action_restores_stock_for_multiple_items(): void
    {
        $productA = Product::factory()->create(['stock' => 10]);
        $productB = Product::factory()->create(['stock' => 20]);
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $productA->id, 'quantity' => 4]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $productB->id, 'quantity' => 6]);

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('cancel')->table($order))
            ->assertNotified();

        $this->assertDatabaseHas(Product::class, ['id' => $productA->id, 'stock' => 14]);
        $this->assertDatabaseHas(Product::class, ['id' => $productB->id, 'stock' => 26]);
    }
}
