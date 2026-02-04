<?php

namespace App\Services\Exceptions;

use Exception;

class WhatsAppApiException extends Exception
{
    public function __construct(
        string $message,
        protected ?array $responseData = null,
        int $code = 0,
        ?Exception $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getResponseData(): ?array
    {
        return $this->responseData;
    }
}
