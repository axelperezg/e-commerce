<?php

namespace Tests\Feature\Jobs;

use App\Jobs\NotifyProductWebhookJob;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotifyProductWebhookJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_sends_post_request_with_product_data(): void
    {
        Http::fake([
            'n8n.hwa-company.com/*' => Http::response([], 200),
        ]);

        $product = Product::factory()->create([
            'sku' => 'GR-001',
            'name' => 'Gold Ring',
            'description' => 'A beautiful gold ring',
        ]);

        $job = new NotifyProductWebhookJob($product, 'created');
        $job->handle();

        Http::assertSent(function ($request) use ($product) {
            return $request->url() === 'https://n8n.hwa-company.com/webhook/joyeria-el-sol/product'
                && $request['id'] === $product->id
                && $request['sku'] === 'GR-001'
                && $request['name'] === 'Gold Ring'
                && $request['description'] === 'A beautiful gold ring'
                && $request['event'] === 'created';
        });
    }

    public function test_job_is_dispatched_on_product_creation(): void
    {
        Bus::fake([NotifyProductWebhookJob::class]);

        Product::factory()->create([
            'name' => 'Silver Necklace',
            'description' => 'A silver necklace',
        ]);

        Bus::assertDispatched(NotifyProductWebhookJob::class, function ($job) {
            return $job->product->name === 'Silver Necklace'
                && $job->event === 'created';
        });
    }

    public function test_job_is_dispatched_on_product_name_update(): void
    {
        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create([
            'name' => 'Old Name',
            'description' => 'Some description',
        ]);

        Bus::assertDispatched(NotifyProductWebhookJob::class);
        Bus::fake([NotifyProductWebhookJob::class]);

        $product->update(['name' => 'New Name']);

        Bus::assertDispatched(NotifyProductWebhookJob::class, function ($job) {
            return $job->product->name === 'New Name'
                && $job->event === 'updated';
        });
    }

    public function test_job_is_dispatched_on_product_description_update(): void
    {
        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create([
            'name' => 'Ring',
            'description' => 'Old description',
        ]);

        Bus::assertDispatched(NotifyProductWebhookJob::class);
        Bus::fake([NotifyProductWebhookJob::class]);

        $product->update(['description' => 'New description']);

        Bus::assertDispatched(NotifyProductWebhookJob::class, function ($job) {
            return $job->product->description === 'New description'
                && $job->event === 'updated';
        });
    }

    public function test_job_is_not_dispatched_on_irrelevant_field_update(): void
    {
        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create([
            'name' => 'Ring',
            'description' => 'Description',
            'price' => 100,
            'stock' => 10,
        ]);

        Bus::assertDispatched(NotifyProductWebhookJob::class);
        Bus::fake([NotifyProductWebhookJob::class]);

        $product->update(['price' => 200, 'stock' => 5]);

        Bus::assertNotDispatched(NotifyProductWebhookJob::class);
    }

    public function test_job_has_retry_configuration(): void
    {
        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create();
        $job = new NotifyProductWebhookJob($product, 'created');

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30, 60], $job->backoff);
    }

    public function test_job_throws_on_failed_response(): void
    {
        Http::fake([
            'n8n.hwa-company.com/*' => Http::response('Server Error', 500),
        ]);

        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create();
        $job = new NotifyProductWebhookJob($product, 'created');

        $this->expectException(\Illuminate\Http\Client\RequestException::class);

        $job->handle();
    }

    public function test_job_sends_correct_event_for_created(): void
    {
        Http::fake([
            'n8n.hwa-company.com/*' => Http::response([], 200),
        ]);

        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create(['name' => 'Test Product']);
        $job = new NotifyProductWebhookJob($product, 'created');
        $job->handle();

        Http::assertSent(function ($request) {
            return $request['event'] === 'created';
        });
    }

    public function test_job_sends_correct_event_for_updated(): void
    {
        Http::fake([
            'n8n.hwa-company.com/*' => Http::response([], 200),
        ]);

        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create(['name' => 'Test Product']);
        $job = new NotifyProductWebhookJob($product, 'updated');
        $job->handle();

        Http::assertSent(function ($request) {
            return $request['event'] === 'updated';
        });
    }

    public function test_job_sends_correct_event_for_deleted(): void
    {
        Http::fake([
            'n8n.hwa-company.com/*' => Http::response([], 200),
        ]);

        $productData = [
            'id' => 123,
            'sku' => 'DEL-001',
            'name' => 'Deleted Product',
            'description' => 'This product was deleted',
        ];

        $job = new NotifyProductWebhookJob($productData, 'deleted');
        $job->handle();

        Http::assertSent(function ($request) {
            return $request['event'] === 'deleted'
                && $request['id'] === 123
                && $request['sku'] === 'DEL-001'
                && $request['name'] === 'Deleted Product'
                && $request['description'] === 'This product was deleted';
        });
    }

    public function test_job_is_dispatched_on_product_deletion(): void
    {
        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create([
            'name' => 'Product to Delete',
            'description' => 'Will be deleted',
        ]);

        Bus::assertDispatched(NotifyProductWebhookJob::class);
        Bus::fake([NotifyProductWebhookJob::class]);

        $product->delete();

        Bus::assertDispatched(NotifyProductWebhookJob::class, function ($job) {
            return is_array($job->product)
                && $job->product['name'] === 'Product to Delete'
                && $job->event === 'deleted';
        });
    }

    public function test_deleted_event_sends_product_data_as_array(): void
    {
        Http::fake([
            'n8n.hwa-company.com/*' => Http::response([], 200),
        ]);

        Bus::fake([NotifyProductWebhookJob::class]);

        $product = Product::factory()->create([
            'sku' => 'DEL-002',
            'name' => 'Product to Delete',
            'description' => 'Will be deleted',
        ]);

        $productId = $product->id;
        $product->delete();

        Bus::assertDispatched(NotifyProductWebhookJob::class, function ($job) use ($productId) {
            return is_array($job->product)
                && $job->product['id'] === $productId
                && $job->product['sku'] === 'DEL-002'
                && $job->product['name'] === 'Product to Delete'
                && $job->product['description'] === 'Will be deleted'
                && $job->event === 'deleted';
        });
    }
}
