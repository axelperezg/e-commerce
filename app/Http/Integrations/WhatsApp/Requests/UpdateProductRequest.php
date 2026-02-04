<?php

namespace App\Http\Integrations\WhatsApp\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class UpdateProductRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        protected string $productId,
        protected ?string $name = null,
        protected ?string $description = null,
        protected ?int $price = null,
        protected ?string $currency = null,
        protected ?string $availability = null,
        protected ?string $imageUrl = null,
        protected ?string $url = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return $this->productId;
    }

    protected function defaultBody(): array
    {
        $body = [];

        if ($this->name !== null) {
            $body['name'] = $this->name;
        }

        if ($this->description !== null) {
            $body['description'] = $this->description;
        }

        if ($this->price !== null) {
            $body['price'] = $this->price;
        }

        if ($this->currency !== null) {
            $body['currency'] = $this->currency;
        }

        if ($this->availability !== null) {
            $body['availability'] = $this->availability;
        }

        if ($this->imageUrl !== null) {
            $body['image_url'] = $this->imageUrl;
        }

        if ($this->url !== null) {
            $body['url'] = $this->url;
        }

        return $body;
    }
}
