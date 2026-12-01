<?php

namespace App\Exceptions;

class InsufficientStockException extends \DomainException
{
    public function __construct(
        public readonly int $variantId,
        public readonly int $warehouseId,
        public readonly int $requested,
        public readonly int $available,
    ) {
        parent::__construct("Insufficient stock for variant {$variantId}: requested {$requested}, available {$available}.");
    }
}
