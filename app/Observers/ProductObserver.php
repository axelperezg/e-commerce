<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\Exceptions\WhatsAppApiException;
use App\Services\WhatsAppCatalogService;
use Illuminate\Support\Facades\Log;

class ProductObserver
{
    public function created(Product $product): void
    {
        if (! $this->shouldSync()) {
            return;
        }

        try {
            $product->updateQuietly(['sync_status' => 'pending']);

            $service = new WhatsAppCatalogService(Setting::instance());
            $response = $service->createProduct($product);

            $product->updateQuietly([
                'whatsapp_product_id' => $response['id'],
                'sync_status' => 'synced',
                'last_synced_at' => now(),
                'sync_error_message' => null,
            ]);

            Log::info('Product synced to WhatsApp', [
                'product_id' => $product->id,
                'whatsapp_product_id' => $response['id'],
            ]);
        } catch (WhatsAppApiException $e) {
            $product->updateQuietly([
                'sync_status' => 'failed',
                'sync_error_message' => $e->getMessage(),
            ]);

            Log::error('Failed to sync product to WhatsApp', [
                'product_id' => $product->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function updated(Product $product): void
    {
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

        try {
            $service = new WhatsAppCatalogService(Setting::instance());
            $service->updateProduct($product->whatsapp_product_id, $product);

            $product->updateQuietly([
                'sync_status' => 'synced',
                'last_synced_at' => now(),
                'sync_error_message' => null,
            ]);

            Log::info('Product updated in WhatsApp', [
                'product_id' => $product->id,
                'whatsapp_product_id' => $product->whatsapp_product_id,
            ]);
        } catch (WhatsAppApiException $e) {
            $product->updateQuietly([
                'sync_status' => 'failed',
                'sync_error_message' => $e->getMessage(),
            ]);

            Log::error('Failed to update product in WhatsApp', [
                'product_id' => $product->id,
                'whatsapp_product_id' => $product->whatsapp_product_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function deleted(Product $product): void
    {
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
