<?php

namespace App\Infrastructure\Notifications;

use App\Domain\Notifications\Notification;
use App\Domain\Notifications\NotificationSender;

final class RetryingNotificationSender implements NotificationSender
{
    public function __construct(
        private readonly NotificationSender $sender,
        private readonly int $maxAttempts = 2,
    ) {
        if ($this->maxAttempts < 1) {
            throw new \InvalidArgumentException('Notification max attempts must be at least one.');
        }
    }

    public function send(Notification $notification): void
    {
        for ($attempt = 1; $attempt <= $this->maxAttempts; ++$attempt) {
            try {
                $this->sender->send($notification);

                return;
            } catch (\Throwable $exception) {
                if ($attempt === $this->maxAttempts) {
                    throw $exception;
                }
            }
        }
    }
}
