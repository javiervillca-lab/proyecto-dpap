<?php

namespace App\Domain\Orders;

use App\Domain\Catalog\Product;

final class OrderLineDraft
{
    public function __construct(
        private readonly Product $product,
        private readonly int $quantity,
    ) {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }
    }

    public function product(): Product
    {
        return $this->product;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }
}
