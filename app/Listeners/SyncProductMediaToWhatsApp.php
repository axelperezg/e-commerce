<?php

namespace App\Listeners;

use App\Jobs\SyncProductToWhatsApp;
use App\Models\Product;
use App\Models\Setting;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class SyncProductMediaToWhatsApp
{
    public function handle(MediaHasBeenAddedEvent $event): void
    {
        $model = $event->media->model;

        if (! $model instanceof Product) {
            return;
        }

        if ($event->media->collection_name !== 'products') {
            return;
        }

        $setting = Setting::query()->first();

        if (! $setting || empty($setting->access_token) || empty($setting->catalog_id)) {
            return;
        }

        $isUpdate = ! empty($model->whatsapp_product_id);

        SyncProductToWhatsApp::dispatch($model, isUpdate: $isUpdate)
            ->delay(now()->addSeconds(3));
    }
}
