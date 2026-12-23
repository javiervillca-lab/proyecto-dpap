<?php

namespace App\Domain\Orders;

use App\Domain\Exception\DomainException;

final class CancelledOrderState implements OrderState
{
    public function confirm(Order $order): void
    {
        throw new DomainException('A cancelled order cannot be confirmed.');
    }

    public function cancel(Order $order): void
    {
        throw new DomainException('A cancelled order cannot be cancelled again.');
    }
}
