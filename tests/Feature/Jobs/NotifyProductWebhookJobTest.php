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
            'name' => 'Gold Ring',
            'description' => 'A beautiful gold ring',
        ]);

        $job = new NotifyProductWebhookJob($product);
        $job->handle();

        Http::assertSent(function ($request) use ($product) {
            return $request->url() === 'https://n8n.hwa-company.com/webhook/joyeria-el-sol/product'
                && $request['id'] === $product->id
                && $request['name'] === 'Gold Ring'
                && $request['description'] === 'A beautiful gold ring';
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
            return $job->product->name === 'Silver Necklace';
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
            return $job->product->name === 'New Name';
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
            return $job->product->description === 'New description';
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
        $job = new NotifyProductWebhookJob($product);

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
        $job = new NotifyProductWebhookJob($product);

        $this->expectException(\Illuminate\Http\Client\RequestException::class);

        $job->handle();
    }
}
