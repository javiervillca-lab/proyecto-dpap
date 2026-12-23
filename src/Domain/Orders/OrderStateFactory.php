<?php

namespace App\Domain\Orders;

use App\Domain\Exception\DomainException;

final class OrderStateFactory
{
    public static function forStatus(OrderStatus $status): OrderState
    {
        return match ($status) {
            OrderStatus::PENDING => new PendingOrderState(),
            OrderStatus::CONFIRMED => new ConfirmedOrderState(),
            OrderStatus::CANCELLED => new CancelledOrderState(),
            default => throw new DomainException('Unknown order status.'),
        };
    }
}
