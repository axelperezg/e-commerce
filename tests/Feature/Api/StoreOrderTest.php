<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_order_with_new_customer(): void
    {
        $product1 = Product::factory()->create(['price' => 100.00, 'sku' => 'SKU-001', 'stock' => 10]);
        $product2 = Product::factory()->create(['price' => 250.50, 'sku' => 'SKU-002', 'stock' => 10]);

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Juan Pérez',
                'phone_number' => '+5214421234567',
            ],
            'items' => [
                ['sku' => 'SKU-001', 'quantity' => 2],
                ['sku' => 'SKU-002', 'quantity' => 1],
            ],
            'street_address' => 'Av. Reforma 123',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
            'location_reference' => 'Frente al parque',
        ]);

        $response->assertStatus(201);

        $response->assertJsonStructure([
            'data' => [
                'id',
                'status',
                'street_address',
                'neighborhood',
                'postal_code',
                'location_reference',
                'total',
                'created_at',
                'updated_at',
                'customer' => ['id', 'name', 'phone_number'],
                'items' => [
                    '*' => ['id', 'product_id', 'product_name', 'quantity', 'unit_price', 'subtotal'],
                ],
            ],
        ]);

        $this->assertDatabaseHas('customers', [
            'name' => 'Juan Pérez',
            'phone_number' => '+5214421234567',
        ]);

        $this->assertDatabaseHas('orders', [
            'street_address' => 'Av. Reforma 123',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
            'status' => OrderStatus::Pending->value,
            'total' => 450.50,
        ]);

        $this->assertDatabaseCount('order_items', 2);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product1->id,
            'quantity' => 2,
            'unit_price' => 100.00,
            'subtotal' => 200.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product2->id,
            'quantity' => 1,
            'unit_price' => 250.50,
            'subtotal' => 250.50,
        ]);
    }

    public function test_reuses_existing_customer_by_phone_number(): void
    {
        $existingCustomer = Customer::factory()->create([
            'name' => 'Nombre Original',
            'phone_number' => '+5214421234567',
        ]);

        $product = Product::factory()->create(['price' => 50.00, 'sku' => 'SKU-003', 'stock' => 10]);

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Nombre Actualizado',
                'phone_number' => '+5214421234567',
            ],
            'items' => [
                ['sku' => 'SKU-003', 'quantity' => 3],
            ],
            'street_address' => 'Calle 5 Norte 200',
            'neighborhood' => 'San Pablo',
            'postal_code' => '76100',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseCount('customers', 1);

        $existingCustomer->refresh();
        $this->assertSame('Nombre Actualizado', $existingCustomer->name);

        $response->assertJsonPath('data.customer.id', $existingCustomer->id);
        $response->assertJsonPath('data.total', '150.00');
    }

    public function test_validation_requires_customer_fields(): void
    {
        $response = $this->postJson('/api/orders', [
            'items' => [],
            'street_address' => 'Calle 1',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'customer.name',
            'customer.phone_number',
            'items',
        ]);
    }

    public function test_validation_requires_items(): void
    {
        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Test',
                'phone_number' => '+521234',
            ],
            'street_address' => 'Calle 1',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items']);
    }

    public function test_validation_rejects_invalid_sku(): void
    {
        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Test',
                'phone_number' => '+521234',
            ],
            'items' => [
                ['sku' => 'INVALID-SKU', 'quantity' => 1],
            ],
            'street_address' => 'Calle 1',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.sku']);
    }

    public function test_validation_requires_address_fields(): void
    {
        $product = Product::factory()->create(['sku' => 'SKU-004', 'stock' => 10]);

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Test',
                'phone_number' => '+521234',
            ],
            'items' => [
                ['sku' => 'SKU-004', 'quantity' => 1],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'street_address',
            'neighborhood',
            'postal_code',
        ]);
    }

    public function test_location_reference_is_optional(): void
    {
        $product = Product::factory()->create(['price' => 100.00, 'sku' => 'SKU-005', 'stock' => 10]);

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Test User',
                'phone_number' => '+521000000',
            ],
            'items' => [
                ['sku' => 'SKU-005', 'quantity' => 1],
            ],
            'street_address' => 'Calle 1',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.location_reference', null);
    }

    public function test_returns_422_with_error_when_single_product_has_insufficient_stock(): void
    {
        $product = Product::factory()->create(['sku' => 'SKU-LOW', 'stock' => 1]);

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Test User',
                'phone_number' => '+521000000',
            ],
            'items' => [
                ['sku' => 'SKU-LOW', 'quantity' => 5],
            ],
            'street_address' => 'Calle 1',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'errors' => [
                'items.0.quantity' => ["El producto 'SKU-LOW' solo tiene 1 unidades disponibles, se solicitaron 5."],
            ],
        ]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_returns_422_with_all_errors_when_multiple_products_have_insufficient_stock(): void
    {
        Product::factory()->create(['sku' => 'SKU-A', 'stock' => 2]);
        Product::factory()->create(['sku' => 'SKU-B', 'stock' => 0]);

        $response = $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Test User',
                'phone_number' => '+521000001',
            ],
            'items' => [
                ['sku' => 'SKU-A', 'quantity' => 10],
                ['sku' => 'SKU-B', 'quantity' => 3],
            ],
            'street_address' => 'Calle 1',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'errors' => [
                'items.0.quantity' => ["El producto 'SKU-A' solo tiene 2 unidades disponibles, se solicitaron 10."],
                'items.1.quantity' => ["El producto 'SKU-B' solo tiene 0 unidades disponibles, se solicitaron 3."],
            ],
        ]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_successful_order_decrements_product_stock(): void
    {
        $product1 = Product::factory()->create(['price' => 100.00, 'sku' => 'SKU-DEC1', 'stock' => 10]);
        $product2 = Product::factory()->create(['price' => 50.00, 'sku' => 'SKU-DEC2', 'stock' => 5]);

        $this->postJson('/api/orders', [
            'customer' => [
                'name' => 'Test User',
                'phone_number' => '+521000002',
            ],
            'items' => [
                ['sku' => 'SKU-DEC1', 'quantity' => 3],
                ['sku' => 'SKU-DEC2', 'quantity' => 2],
            ],
            'street_address' => 'Calle 1',
            'neighborhood' => 'Centro',
            'postal_code' => '76000',
        ])->assertStatus(201);

        $this->assertDatabaseHas('products', ['sku' => 'SKU-DEC1', 'stock' => 7]);
        $this->assertDatabaseHas('products', ['sku' => 'SKU-DEC2', 'stock' => 3]);
    }
}
