<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_can_list_customers(): void
    {
        $customers = Customer::factory()->count(3)->create();

        Livewire::test(ListCustomers::class)
            ->assertOk()
            ->assertCanSeeTableRecords($customers);
    }

    public function test_can_render_create_customer_page(): void
    {
        Livewire::test(CreateCustomer::class)
            ->assertOk();
    }

    public function test_can_render_edit_customer_page(): void
    {
        $customer = Customer::factory()->create();

        Livewire::test(EditCustomer::class, ['record' => $customer->id])
            ->assertOk();
    }
}
