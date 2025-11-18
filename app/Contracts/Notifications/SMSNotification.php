<?php

declare(strict_types=1);

namespace App\Contracts\Notifications;

interface SMSNotification
{
    public function toSMS(object $notifiable): void;
}
