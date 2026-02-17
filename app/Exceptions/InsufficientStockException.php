<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(int $currentStock, int $requestedQuantity)
    {
        parent::__construct("Insufficient stock. Available: {$currentStock}, requested: {$requestedQuantity}.");
    }
}
