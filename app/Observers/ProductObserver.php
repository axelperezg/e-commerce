<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\Exceptions\WhatsAppApiException;
use App\Services\WhatsAppCatalogService;
use Illuminate\Support\Facades\Log;

class ProductObserver
{
    public function created(Product $product): void
    {
        if (! $this->shouldSync($product)) {
            return;
        }

        try {
            $product->updateQuietly(['sync_status' => 'pending']);

            $service = new WhatsAppCatalogService($product->company);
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
        if (! $this->shouldSync($product)) {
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
            $service = new WhatsAppCatalogService($product->company);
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

        if (! $this->companyHasCredentials($product)) {
            return;
        }

        try {
            $service = new WhatsAppCatalogService($product->company);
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

    private function shouldSync(Product $product): bool
    {
        if (! $product->relationLoaded('company')) {
            $product->load('company');
        }

        return $this->companyHasCredentials($product);
    }

    private function companyHasCredentials(Product $product): bool
    {
        if (empty($product->company)) {
            return false;
        }

        $credentials = $product->company->credentials ?? [];

        return ! empty($credentials['access_token']) && ! empty($credentials['catalog_id']);
    }
}
