<?php

namespace App\Services;

use RuntimeException;

class OutOfStockException extends RuntimeException
{
    public function __construct(public readonly string $productName)
    {
        parent::__construct("{$productName} does not have enough stock.");
    }
}
