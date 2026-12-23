<?php

namespace App\Domain\Orders;

final class PendingOrderState implements OrderState
{
    public function confirm(Order $order): void
    {
        $order->markConfirmed();
    }

    public function cancel(Order $order): void
    {
        $order->markCancelled();
    }
}
