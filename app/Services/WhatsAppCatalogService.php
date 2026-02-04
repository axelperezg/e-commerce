<?php

namespace App\Services;

use App\Http\Integrations\WhatsApp\Requests\CreateProductRequest;
use App\Http\Integrations\WhatsApp\Requests\DeleteProductRequest;
use App\Http\Integrations\WhatsApp\Requests\GetProductRequest;
use App\Http\Integrations\WhatsApp\Requests\ListProductsRequest;
use App\Http\Integrations\WhatsApp\Requests\UpdateProductRequest;
use App\Http\Integrations\WhatsApp\WhatsAppConnector;
use App\Models\Company;
use App\Models\Product;
use App\Services\Exceptions\WhatsAppApiException;
use Illuminate\Support\Facades\Log;
use Saloon\Exceptions\Request\RequestException;

class WhatsAppCatalogService
{
    private WhatsAppConnector $connector;

    public function __construct(private readonly Company $company)
    {
        $accessToken = $this->company->credentials['access_token'] ?? null;

        if (empty($accessToken)) {
            throw new WhatsAppApiException('WhatsApp access token not configured for this company');
        }

        $this->connector = new WhatsAppConnector($accessToken);
    }

    public function createProduct(Product $product): array
    {
        $catalogId = $this->getCatalogId();

        try {
            $request = new CreateProductRequest(
                catalogId: $catalogId,
                retailerId: (string) $product->id,
                name: $product->name,
                description: $product->description ?? '',
                price: $this->convertPriceToCents($product->price),
                currency: $this->getCurrency(),
                availability: $product->stock > 0 ? 'in stock' : 'out of stock',
                condition: 'new',
                imageUrl: $this->getProductImageUrl($product),
                url: $this->getProductUrl($product),
            );

            $response = $this->connector->send($request);
            $data = $response->json();

            Log::info('WhatsApp product created', [
                'product_id' => $product->id,
                'whatsapp_product_id' => $data['id'] ?? null,
            ]);

            return $data;
        } catch (RequestException $e) {
            $this->handleRequestException($e, 'create');
        }
    }

    public function updateProduct(string $productId, Product $product): array
    {
        try {
            $request = new UpdateProductRequest(
                productId: $productId,
                name: $product->name,
                description: $product->description ?? null,
                price: $this->convertPriceToCents($product->price),
                currency: $this->getCurrency(),
                availability: $product->stock > 0 ? 'in stock' : 'out of stock',
                imageUrl: $this->getProductImageUrl($product),
                url: $this->getProductUrl($product),
            );

            $response = $this->connector->send($request);
            $data = $response->json();

            Log::info('WhatsApp product updated', [
                'product_id' => $product->id,
                'whatsapp_product_id' => $productId,
            ]);

            return $data;
        } catch (RequestException $e) {
            $this->handleRequestException($e, 'update');
        }
    }

    public function deleteProduct(string $productId): bool
    {
        try {
            $request = new DeleteProductRequest($productId);
            $response = $this->connector->send($request);

            Log::info('WhatsApp product deleted', [
                'whatsapp_product_id' => $productId,
            ]);

            return $response->json()['success'] ?? true;
        } catch (RequestException $e) {
            $this->handleRequestException($e, 'delete');
        }
    }

    public function getProduct(string $productId): array
    {
        try {
            $request = new GetProductRequest($productId);
            $response = $this->connector->send($request);

            return $response->json();
        } catch (RequestException $e) {
            $this->handleRequestException($e, 'get');
        }
    }

    public function listProducts(): array
    {
        $catalogId = $this->getCatalogId();

        try {
            $request = new ListProductsRequest($catalogId);
            $response = $this->connector->send($request);

            return $response->json()['data'] ?? [];
        } catch (RequestException $e) {
            $this->handleRequestException($e, 'list');
        }
    }

    private function getCatalogId(): string
    {
        $catalogId = $this->company->credentials['catalog_id'] ?? null;

        if (empty($catalogId)) {
            throw new WhatsAppApiException('WhatsApp catalog_id not configured for this company');
        }

        return $catalogId;
    }

    private function getCurrency(): string
    {
        return $this->company->credentials['currency'] ?? 'MXN';
    }

    private function convertPriceToCents(float $price): int
    {
        return (int) round($price * 100);
    }

    private function getProductImageUrl(Product $product): string
    {
        if ($product->hasMedia('images')) {
            return $product->getFirstMediaUrl('images');
        }

        return 'https://placehold.co/400x400/gray/white?text=No+Image';
    }

    private function getProductUrl(Product $product): string
    {
        return config('app.url')."/products/{$product->id}";
    }

    private function handleRequestException(RequestException $e, string $operation): never
    {
        $response = $e->getResponse();
        $data = $response->json();

        $message = $data['error']['message'] ?? 'Unknown WhatsApp API error';
        $code = $data['error']['code'] ?? 0;

        Log::error("WhatsApp API error during {$operation}", [
            'message' => $message,
            'code' => $code,
            'response' => $data,
        ]);

        throw new WhatsAppApiException(
            message: "WhatsApp API error: {$message}",
            responseData: $data,
            code: $code,
            previous: $e,
        );
    }
}
