<?php

namespace App\Providers;

use App\Listeners\SyncProductMediaToWhatsApp;
use App\Models\Product;
use App\Observers\ProductObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::forceScheme('https');
        Product::observe(ProductObserver::class);

        Event::listen(
            MediaHasBeenAddedEvent::class,
            SyncProductMediaToWhatsApp::class
        );
    }
}
