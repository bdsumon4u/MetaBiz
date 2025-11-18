<?php

declare(strict_types=1);

namespace App\Channels;

use App\Contracts\Notifications\SMSNotification;

final class SMSChannel
{
    /**
     * Send the given notification.
     */
    public function send(object $notifiable, SMSNotification $notification): void
    {
        $notification->toSMS($notifiable);

        // Send notification to the $notifiable instance...
    }
}
