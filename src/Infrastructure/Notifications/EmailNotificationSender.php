<?php

namespace App\Infrastructure\Notifications;

use App\Domain\Notifications\Notification;
use App\Domain\Notifications\NotificationSender;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class EmailNotificationSender implements NotificationSender
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $fromAddress,
    ) {
    }

    public function send(Notification $notification): void
    {
        $email = (new Email())
            ->from($this->fromAddress)
            ->to($notification->recipient())
            ->subject($notification->subject())
            ->text($notification->body());

        $this->mailer->send($email);
    }
}
