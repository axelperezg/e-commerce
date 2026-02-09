<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyProductWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public function __construct(
        public Product|array $product,
        public string $event
    ) {}

    public function handle(): void
    {
        $payload = $this->preparePayload();

        $response = Http::post('https://n8n.hwa-company.com/webhook/joyeria-el-sol/product', $payload);

        if ($response->successful()) {
            Log::info('Product webhook notification sent', [
                'product_id' => $payload['id'],
                'event' => $this->event,
            ]);
        } else {
            Log::error('Product webhook notification failed', [
                'product_id' => $payload['id'],
                'event' => $this->event,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $response->throw();
        }
    }

    private function preparePayload(): array
    {
        if ($this->product instanceof Product) {
            return [
                'id' => $this->product->id,
                'sku' => $this->product->sku,
                'name' => $this->product->name,
                'description' => $this->product->description,
                'event' => $this->event,
            ];
        }

        return [
            'id' => $this->product['id'],
            'sku' => $this->product['sku'],
            'name' => $this->product['name'],
            'description' => $this->product['description'],
            'event' => $this->event,
        ];
    }
}
