<?php

namespace App\Application\Orders;

final class PlaceOrderLine
{
    public function __construct(
        private readonly int $productId,
        private readonly int $quantity,
    ) {
        if ($productId <= 0 || $quantity <= 0) {
            throw new \InvalidArgumentException('Product id and quantity must be positive.');
        }
    }

    public function productId(): int
    {
        return $this->productId;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }
}
