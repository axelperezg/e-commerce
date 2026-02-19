<?php

namespace App\Jobs;

use App\Models\Gallery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class NotifyGalleryWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public function __construct(public Gallery $gallery) {}

    public function handle(): void
    {
        $this->gallery->loadMissing('media');

        $excel = $this->gallery->getExcelFile();
        $images = $this->gallery->getImages();

        $payload = [
            'id' => $this->gallery->id,
            'name' => $this->gallery->name,
            'excel' => $excel ? [
                'url' => $excel->getFullUrl(),
                'original_filename' => $this->getOriginalFilename($excel),
            ] : null,
            'images' => $images
                ->map(fn (Media $media): array => [
                    'url' => $media->getFullUrl(),
                    'original_filename' => $this->getOriginalFilename($media),
                ])
                ->values()
                ->all(),
        ];

        $response = Http::post(config('services.n8n.webhooks.gallery'), $payload);

        if ($response->successful()) {
            Log::info('Gallery webhook notification sent', [
                'gallery_id' => $this->gallery->id,
            ]);

            return;
        }

        Log::error('Gallery webhook notification failed', [
            'gallery_id' => $this->gallery->id,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        $response->throw();
    }

    private function getOriginalFilename(Media $media): string
    {
        if (! empty($media->extension)) {
            return "{$media->name}.{$media->extension}";
        }

        return $media->name;
    }
}
