<?php

namespace App\Http\Integrations\WhatsApp\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetProductRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        protected string $productId,
        protected array $fields = ['id', 'name', 'description', 'price', 'availability', 'condition', 'image_url', 'url'],
    ) {}

    public function resolveEndpoint(): string
    {
        return $this->productId;
    }

    protected function defaultQuery(): array
    {
        return [
            'fields' => implode(',', $this->fields),
        ];
    }
}
