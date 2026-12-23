<?php

namespace App\Tests\Domain\Orders;

use App\Domain\Exception\DomainException;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderLine;
use App\Domain\Orders\OrderStatus;
use App\Domain\Shared\Money;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    public function testConfirmsAndCancelsAnOrder(): void
    {
        $order = new Order('CUST-1', 'customer@example.com', [
            new OrderLine(1, 2, new Money(1250, 'BOB')),
        ]);

        self::assertSame(OrderStatus::PENDING, $order->status());
        $order->confirm();
        self::assertSame(OrderStatus::CONFIRMED, $order->status());
        self::assertTrue($order->total()->equals(new Money(2500, 'BOB')));

        $order->cancel();
        self::assertSame(OrderStatus::CANCELLED, $order->status());
    }

    public function testRejectsASecondCancellation(): void
    {
        $order = new Order('CUST-1', 'customer@example.com', [
            new OrderLine(1, 1, new Money(100, 'BOB')),
        ]);
        $order->cancel();

        $this->expectException(DomainException::class);
        $order->cancel();
    }
}
