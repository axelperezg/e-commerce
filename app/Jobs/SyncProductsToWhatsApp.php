<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SyncProductsToWhatsApp implements ShouldQueue
{
    use Queueable;

    /**
     * @param  Collection<int, int>  $productIds
     */
    public function __construct(
        public Collection $productIds
    ) {}

    public function handle(): void
    {
        $setting = Setting::query()->first();

        if (! $setting || empty($setting->access_token) || empty($setting->catalog_id)) {
            Log::warning('WhatsApp sync skipped: missing access_token or catalog_id');

            return;
        }

        $products = Product::whereIn('id', $this->productIds)->get();

        $successCount = 0;
        $failedCount = 0;

        foreach ($products as $product) {
            $isUpdate = ! empty($product->whatsapp_product_id);

            try {
                SyncProductToWhatsApp::dispatch($product, $isUpdate);
                $successCount++;
            } catch (\Exception $e) {
                $failedCount++;

                Log::error('Failed to dispatch WhatsApp sync for product', [
                    'product_id' => $product->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Bulk WhatsApp sync dispatched', [
            'total' => $products->count(),
            'dispatched' => $successCount,
            'failed' => $failedCount,
        ]);
    }
}
