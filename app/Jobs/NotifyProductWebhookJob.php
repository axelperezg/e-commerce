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
        public Product $product
    ) {}

    public function handle(): void
    {
        $response = Http::post('https://n8n.hwa-company.com/webhook/joyeria-el-sol/product', [
            'id' => $this->product->id,
            'name' => $this->product->name,
            'description' => $this->product->description,
        ]);

        if ($response->successful()) {
            Log::info('Product webhook notification sent', [
                'product_id' => $this->product->id,
            ]);
        } else {
            Log::error('Product webhook notification failed', [
                'product_id' => $this->product->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $response->throw();
        }
    }
}
