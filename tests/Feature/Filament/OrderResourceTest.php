<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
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
}
