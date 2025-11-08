<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Otp;
use App\Notifications\OtpNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

final readonly class OtpService
{
    /**
     * OTP expiration time in minutes
     */
    private const EXPIRATION_MINUTES = 10;

    /**
     * OTP code length
     */
    private const CODE_LENGTH = 6;

    /**
     * Generate and send OTP for email
     */
    public function sendEmailOtp(string $email, ?string $sessionId = null): Otp
    {
        // Invalidate previous unverified OTPs for this email
        Otp::query()
            ->where('identifier', $email)
            ->where('type', 'email')
            ->where('verified', false)
            ->delete();

        $code = $this->generateCode();
        $otp = Otp::query()->create([
            'identifier' => $email,
            'type' => 'email',
            'code' => $code,
            'expires_at' => now()->addMinutes(self::EXPIRATION_MINUTES),
            'verified' => false,
            'session_id' => $sessionId ?? Str::uuid()->toString(),
        ]);

        // Send OTP via email
        Notification::route('mail', $email)->notify(new OtpNotification($code, 'email'));

        return $otp;
    }

    /**
     * Generate and send OTP for phone
     */
    public function sendPhoneOtp(string $phone, ?string $sessionId = null): Otp
    {
        // Invalidate previous unverified OTPs for this phone
        Otp::query()
            ->where('identifier', $phone)
            ->where('type', 'phone')
            ->where('verified', false)
            ->delete();

        $code = $this->generateCode();
        $otp = Otp::query()->create([
            'identifier' => $phone,
            'type' => 'phone',
            'code' => $code,
            'expires_at' => now()->addMinutes(self::EXPIRATION_MINUTES),
            'verified' => false,
            'session_id' => $sessionId ?? Str::uuid()->toString(),
        ]);

        // Send OTP via SMS (you'll need to implement SMS sending)
        // For now, we'll use a notification that can be extended
        Notification::route('sms', $phone)->notify(new OtpNotification($code, 'phone'));

        return $otp;
    }

    /**
     * Verify OTP code
     */
    public function verifyOtp(string $identifier, string $type, string $code, ?string $sessionId = null): bool
    {
        $otp = Otp::query()
            ->where('identifier', $identifier)
            ->where('type', $type)
            ->where('code', $code)
            ->where('verified', false)
            ->when($sessionId, fn (Builder $query) => $query->where('session_id', $sessionId))
            ->first();

        if (! $otp || ! $otp->isValid()) {
            return false;
        }

        $otp->update(['verified' => true]);

        return true;
    }

    /**
     * Get the latest unverified OTP for an identifier
     */
    public function getLatestOtp(string $identifier, string $type, ?string $sessionId = null): ?Otp
    {
        return Otp::query()
            ->where('identifier', $identifier)
            ->where('type', $type)
            ->where('verified', false)
            ->when($sessionId, fn (Builder $query) => $query->where('session_id', $sessionId))
            ->where('expires_at', '>', now())
            ->latest()
            ->first();
    }

    /**
     * Generate a random 6-digit OTP code
     */
    private function generateCode(): string
    {
        return mb_str_pad((string) random_int(0, 999999), self::CODE_LENGTH, '0', STR_PAD_LEFT);
    }
}
