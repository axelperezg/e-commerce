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

        if (empty($model->whatsapp_product_id)) {
            return;
        }

        $setting = Setting::query()->first();

        if (! $setting || empty($setting->access_token) || empty($setting->catalog_id)) {
            return;
        }

        SyncProductToWhatsApp::dispatch($model, isUpdate: true)
            ->delay(now()->addSeconds(3));
    }
}
