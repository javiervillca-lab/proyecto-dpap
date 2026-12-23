<?php

namespace App\Domain\Reports;

use App\Domain\Shared\Money;

final class SalesReportLine
{
    public function __construct(
        private readonly int $productId,
        private readonly int $quantity,
        private readonly Money $revenue,
    ) {
        if ($productId <= 0) {
            throw new \InvalidArgumentException('Product id must be positive.');
        }
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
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

    public function revenue(): Money
    {
        return $this->revenue;
    }
}
