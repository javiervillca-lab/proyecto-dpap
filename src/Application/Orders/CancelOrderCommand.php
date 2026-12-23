<?php

namespace App\Application\Orders;

final class CancelOrderCommand
{
    public function __construct(private readonly int $orderId)
    {
        if ($orderId <= 0) {
            throw new \InvalidArgumentException('Order id must be positive.');
        }
    }

    public function orderId(): int
    {
        return $this->orderId;
    }
}
