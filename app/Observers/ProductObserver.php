<?php

namespace App\Observers;

use App\Jobs\NotifyProductWebhookJob;
use App\Jobs\SyncProductToWhatsApp;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Exceptions\WhatsAppApiException;
use App\Services\WhatsAppCatalogService;
use Illuminate\Support\Facades\Log;

class ProductObserver
{
    public function created(Product $product): void
    {
        NotifyProductWebhookJob::dispatch($product, 'created');

        if (! $this->shouldSync()) {
            return;
        }

        SyncProductToWhatsApp::dispatch($product, isUpdate: false)
            ->delay(now()->addSeconds(3));
    }

    public function updated(Product $product): void
    {
        if ($product->wasChanged(['name', 'description'])) {
            NotifyProductWebhookJob::dispatch($product, 'updated');
        }

        if (! $this->shouldSync()) {
            return;
        }

        if (empty($product->whatsapp_product_id)) {
            return;
        }

        $relevantFields = ['name', 'description', 'price', 'stock'];
        $hasRelevantChanges = false;

        foreach ($relevantFields as $field) {
            if ($product->wasChanged($field)) {
                $hasRelevantChanges = true;

                break;
            }
        }

        if (! $hasRelevantChanges) {
            return;
        }

        SyncProductToWhatsApp::dispatch($product, isUpdate: true)
            ->delay(now()->addSeconds(3));
    }

    public function deleted(Product $product): void
    {
        NotifyProductWebhookJob::dispatch([
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'description' => $product->description,
        ], 'deleted');

        if (empty($product->whatsapp_product_id)) {
            return;
        }

        if (! $this->settingHasCredentials()) {
            return;
        }

        try {
            $service = new WhatsAppCatalogService(Setting::instance());
            $service->deleteProduct($product->whatsapp_product_id);

            Log::info('Product deleted from WhatsApp', [
                'product_id' => $product->id,
                'whatsapp_product_id' => $product->whatsapp_product_id,
            ]);
        } catch (WhatsAppApiException $e) {
            Log::error('Failed to delete product from WhatsApp', [
                'product_id' => $product->id,
                'whatsapp_product_id' => $product->whatsapp_product_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function shouldSync(): bool
    {
        return $this->settingHasCredentials();
    }

    private function settingHasCredentials(): bool
    {
        $setting = Setting::query()->first();

        if (! $setting) {
            return false;
        }

        return ! empty($setting->access_token) && ! empty($setting->catalog_id);
    }
}
