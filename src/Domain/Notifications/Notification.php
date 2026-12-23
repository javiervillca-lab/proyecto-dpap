<?php

namespace App\Domain\Notifications;

final class Notification
{
    public function __construct(
        private readonly string $recipient,
        private readonly string $subject,
        private readonly string $body,
    ) {
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Notification recipient is invalid.');
        }
        if ('' === trim($subject) || '' === trim($body)) {
            throw new \InvalidArgumentException('Notification subject and body cannot be empty.');
        }
    }

    public function recipient(): string
    {
        return $this->recipient;
    }

    public function subject(): string
    {
        return $this->subject;
    }

    public function body(): string
    {
        return $this->body;
    }
}
