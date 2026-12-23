<?php

namespace App\Domain\Notifications;

use App\Domain\Orders\Order;

final class NotificationFactory
{
    public function orderPlaced(Order $order): Notification
    {
        return new Notification(
            $order->customerEmail(),
            'Pedido confirmado',
            sprintf('Tu pedido #%d fue confirmado por un total de %d %s.', $order->id(), $order->total()->amountInCents(), $order->total()->currency()),
        );
    }

    public function orderCancelled(Order $order): Notification
    {
        return new Notification(
            $order->customerEmail(),
            'Pedido cancelado',
            sprintf('Tu pedido #%d fue cancelado.', $order->id()),
        );
    }
}
