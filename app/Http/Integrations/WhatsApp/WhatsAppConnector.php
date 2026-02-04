<?php

namespace App\Http\Integrations\WhatsApp;

use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;

class WhatsAppConnector extends Connector
{
    public function __construct(private readonly string $accessToken) {}

    public function resolveBaseUrl(): string
    {
        return 'https://graph.facebook.com/v23.0/';
    }

    protected function defaultAuth(): TokenAuthenticator
    {
        return new TokenAuthenticator($this->accessToken);
    }

    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }
}
