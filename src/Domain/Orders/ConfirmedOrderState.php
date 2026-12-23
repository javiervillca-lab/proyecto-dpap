<?php

namespace App\Domain\Orders;

use App\Domain\Exception\DomainException;

final class ConfirmedOrderState implements OrderState
{
    public function confirm(Order $order): void
    {
        throw new DomainException('A confirmed order cannot be confirmed again.');
    }

    public function cancel(Order $order): void
    {
        $order->markCancelled();
    }
}
