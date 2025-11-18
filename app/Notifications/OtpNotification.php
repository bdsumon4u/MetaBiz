<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Channels\SMSChannel;
use App\Contracts\Notifications\SMSNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

final class OtpNotification extends Notification implements ShouldQueue, SMSNotification
{
    use Queueable;

    public function __construct(
        private readonly string $code,
        private readonly string $type, // 'email' or 'phone'
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return match ($this->type) {
            'email' => ['mail'],
            'phone' => [SMSChannel::class],
            default => ['mail'],
        };
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your OTP Verification Code')
            ->line('Your OTP verification code is:')
            ->line("**{$this->code}**")
            ->line('This code will expire in 10 minutes.')
            ->line('If you did not request this code, please ignore this email.');
    }

    /**
     * Get the log representation of the notification (for SMS in development).
     */
    public function toSMS(object $notifiable): void
    {
        Log::info('SMS OTP sent', [
            'to' => $notifiable->routeNotificationFor('sms'),
            'code' => $this->code,
        ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'code' => $this->code,
            'type' => $this->type,
        ];
    }
}
