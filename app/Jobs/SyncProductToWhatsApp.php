<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Setting;
use App\Services\Exceptions\WhatsAppApiException;
use App\Services\WhatsAppCatalogService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncProductToWhatsApp implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Product $product,
        public bool $isUpdate = false
    ) {}

    public function handle(): void
    {
        $setting = Setting::query()->first();

        if (! $setting || empty($setting->access_token) || empty($setting->catalog_id)) {
            return;
        }

        try {
            $service = new WhatsAppCatalogService($setting);

            if ($this->isUpdate && ! empty($this->product->whatsapp_product_id)) {
                $service->updateProduct($this->product->whatsapp_product_id, $this->product);

                $this->product->updateQuietly([
                    'sync_status' => 'synced',
                    'last_synced_at' => now(),
                    'sync_error_message' => null,
                ]);

                Log::info('Product updated in WhatsApp', [
                    'product_id' => $this->product->id,
                    'whatsapp_product_id' => $this->product->whatsapp_product_id,
                ]);
            } else {
                $this->product->updateQuietly(['sync_status' => 'pending']);

                $response = $service->createProduct($this->product);

                $whatsappProductId = $response['id'] ?? $response['handle'] ?? null;

                $this->product->updateQuietly([
                    'whatsapp_product_id' => $whatsappProductId,
                    'sync_status' => 'synced',
                    'last_synced_at' => now(),
                    'sync_error_message' => null,
                ]);

                Log::info('Product synced to WhatsApp', [
                    'product_id' => $this->product->id,
                    'whatsapp_product_id' => $whatsappProductId,
                ]);
            }
        } catch (WhatsAppApiException $e) {
            $this->product->updateQuietly([
                'sync_status' => 'failed',
                'sync_error_message' => $e->getMessage(),
            ]);

            Log::error('Failed to sync product to WhatsApp', [
                'product_id' => $this->product->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
