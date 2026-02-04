<?php

namespace App\Http\Integrations\WhatsApp\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class ListProductsRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        protected string $catalogId,
        protected array $fields = ['id', 'name', 'description', 'price', 'availability', 'condition', 'image_url', 'url', 'retailer_id'],
    ) {}

    public function resolveEndpoint(): string
    {
        return "{$this->catalogId}/products";
    }

    protected function defaultQuery(): array
    {
        return [
            'fields' => implode(',', $this->fields),
        ];
    }
}
