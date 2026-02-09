<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessProductImage implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The backoff strategy (seconds) between retries.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        public Product $product,
        public string $imageUrl
    ) {}

    public function handle(): void
    {
        try {
            $url = $this->normalizeUrl($this->imageUrl);

            if (empty($url)) {
                Log::warning('Product image URL is empty after normalization', [
                    'product_id' => $this->product->id,
                    'original_url' => $this->imageUrl,
                ]);

                return;
            }

            $this->validateImageUrl($url);

            // Clear existing image in the collection (singleFile handles this, but be explicit)
            $this->product->clearMediaCollection('products');

            $this->product
                ->addMediaFromUrl($url)
                ->toMediaCollection('products');

            Log::info('Product image processed successfully', [
                'product_id' => $this->product->id,
                'url' => $url,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to process product image', [
                'product_id' => $this->product->id,
                'url' => $this->imageUrl,
                'error' => $e->getMessage(),
            ]);

            // Only rethrow if we have retries left so it gets retried
            if ($this->attempts() < $this->tries) {
                throw $e;
            }

            // On final attempt, fail gracefully without blocking the import
        }
    }

    /**
     * Normalize the URL, handling special cases like Google Drive links.
     */
    private function normalizeUrl(string $url): string
    {
        $url = trim($url);

        // Handle Google Drive sharing URLs
        // Format: https://drive.google.com/file/d/{FILE_ID}/view?usp=sharing
        // Convert to: https://drive.google.com/uc?export=download&id={FILE_ID}
        if (preg_match('#drive\.google\.com/file/d/([^/]+)#', $url, $matches)) {
            return 'https://drive.google.com/uc?export=download&id='.$matches[1];
        }

        // Handle Google Drive open URLs
        // Format: https://drive.google.com/open?id={FILE_ID}
        if (preg_match('#drive\.google\.com/open\?id=([^&]+)#', $url, $matches)) {
            return 'https://drive.google.com/uc?export=download&id='.$matches[1];
        }

        return $url;
    }

    /**
     * Validate the image URL before downloading.
     *
     * @throws \RuntimeException
     */
    private function validateImageUrl(string $url): void
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \RuntimeException("Invalid image URL: {$url}");
        }

        // Check file extension from URL (if available)
        $path = parse_url($url, PHP_URL_PATH);

        if ($path) {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if ($extension && ! in_array($extension, $allowedExtensions)) {
                throw new \RuntimeException("Unsupported image format: {$extension}");
            }
        }
    }
}
