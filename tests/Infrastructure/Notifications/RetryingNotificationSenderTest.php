<?php

namespace App\Tests\Infrastructure\Notifications;

use App\Domain\Notifications\Notification;
use App\Domain\Notifications\NotificationSender;
use App\Infrastructure\Notifications\RetryingNotificationSender;
use PHPUnit\Framework\TestCase;

final class RetryingNotificationSenderTest extends TestCase
{
    public function testRetriesOnceAndSucceeds(): void
    {
        $attempts = 0;
        $innerSender = new class($attempts) implements NotificationSender {
            public function __construct(private int &$attempts)
            {
            }

            public function send(Notification $notification): void
            {
                ++$this->attempts;
                if (1 === $this->attempts) {
                    throw new \RuntimeException('Temporary delivery failure.');
                }
            }
        };
        $notification = new Notification(
            'customer@example.com',
            'Pedido confirmado',
            'Tu pedido fue confirmado.',
        );

        $sender = new RetryingNotificationSender($innerSender);
        $sender->send($notification);

        self::assertSame(2, $attempts);
    }

    public function testStopsAfterMaximumAttempts(): void
    {
        $attempts = 0;
        $innerSender = new class($attempts) implements NotificationSender {
            public function __construct(private int &$attempts)
            {
            }

            public function send(Notification $notification): void
            {
                ++$this->attempts;
                throw new \RuntimeException('Delivery unavailable.');
            }
        };
        $notification = new Notification(
            'customer@example.com',
            'Pedido confirmado',
            'Tu pedido fue confirmado.',
        );

        $this->expectException(\RuntimeException::class);

        try {
            (new RetryingNotificationSender($innerSender, 3))->send($notification);
        } finally {
            self::assertSame(3, $attempts);
        }
    }
}
