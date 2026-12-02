<?php

namespace App\Services;

use RuntimeException;

class EmptyCartException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The cart is empty.');
    }
}
