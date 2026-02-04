<?php

namespace App\Http\Integrations\WhatsApp\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class CreateProductRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        protected string $catalogId,
        protected string $retailerId,
        protected string $name,
        protected string $description,
        protected int $price,
        protected string $currency,
        protected string $availability,
        protected string $condition,
        protected string $imageUrl,
        protected string $url,
    ) {}

    public function resolveEndpoint(): string
    {
        return "{$this->catalogId}/products";
    }

    protected function defaultBody(): array
    {
        return [
            'retailer_id' => $this->retailerId,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'currency' => $this->currency,
            'availability' => $this->availability,
            'condition' => $this->condition,
            'image_url' => $this->imageUrl,
            'url' => $this->url,
        ];
    }
}
