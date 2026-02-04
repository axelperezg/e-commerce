<?php

namespace App\Http\Integrations\WhatsApp\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class DeleteProductRequest extends Request
{
    protected Method $method = Method::DELETE;

    public function __construct(protected string $productId) {}

    public function resolveEndpoint(): string
    {
        return $this->productId;
    }
}
