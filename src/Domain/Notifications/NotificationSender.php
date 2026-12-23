<?php

namespace App\Domain\Notifications;

interface NotificationSender
{
    public function send(Notification $notification): void;
}
