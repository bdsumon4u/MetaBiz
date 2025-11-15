<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Tenancy;

use App\Filament\Tenant\Pages\Tenancy\Schemas\TenantSchema;
use App\Models\Tenant;
use App\Services\OtpService;
use Filament\Facades\Filament;
use Filament\Pages\Tenancy\RegisterTenant as BaseRegisterTenant;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Arr;

final class RegisterTenant extends BaseRegisterTenant
{
    protected Width|string|null $maxWidth = Width::Full;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected string $view = 'filament.tenant.pages.tenancy.register-tenant';

    public static function getLabel(): string
    {
        return 'Register Tenant';
    }

    public function mount(): void
    {
        parent::mount();

        if (! app()->isProduction()) {
            $this->form->fill([
                'domain' => 'acme',
                'name' => 'Acme',
                'email' => 'acme@hotash.tech',
                'phone' => '01717171717',
                'about' => 'Acme is a company that makes widgets. It is a great company.',
                'street' => '123 Main St, Anytown, USA',
                'district' => 'Anytown',
                'city' => 'Anytown',
            ]);
        }
    }

    public function form(Schema $schema): Schema
    {
        return TenantSchema::configure($schema);
    }

    public function sendEmailOtp(): void
    {
        $data = $this->form->getState();
        $email = $data['email'] ?? null;

        if (! $email) {
            \Filament\Notifications\Notification::make()
                ->title('Email required')
                ->body('Please enter your email address first.')
                ->danger()
                ->send();

            return;
        }

        // Validate email format
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            \Filament\Notifications\Notification::make()
                ->title('Invalid email')
                ->body('Please enter a valid email address.')
                ->danger()
                ->send();

            return;
        }

        $service = app(OtpService::class);
        $sessionId = session()->getId();
        $service->sendEmailOtp($email, $sessionId);

        \Filament\Notifications\Notification::make()
            ->title('OTP sent')
            ->body('A verification code has been sent to your email address.')
            ->success()
            ->send();
    }

    public function sendPhoneOtp(): void
    {
        $data = $this->form->getState();
        $phone = $data['phone'] ?? null;

        if (! $phone) {
            \Filament\Notifications\Notification::make()
                ->title('Phone required')
                ->body('Please enter your phone number first.')
                ->danger()
                ->send();

            return;
        }

        $service = app(OtpService::class);
        $sessionId = session()->getId();
        $service->sendPhoneOtp($phone, $sessionId);

        \Filament\Notifications\Notification::make()
            ->title('OTP sent')
            ->body('A verification code has been sent to your phone number.')
            ->success()
            ->send();
    }

    protected function handleRegistration(array $data): Tenant
    {
        $sessionId = session()->getId();
        $otpService = app(OtpService::class);

        // Verify email OTP if provided (optional)
        $emailVerified = false;
        if (filled($data['email_otp'] ?? '')) {
            $emailVerified = $otpService->verifyOtp($data['email'], 'email', $data['email_otp'], $sessionId);
            if (! $emailVerified) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email_otp' => 'Email verification code is invalid or expired.',
                ]);
            }
        }

        // Verify phone OTP if provided (optional)
        $phoneVerified = false;
        if (filled($data['phone_otp'] ?? '')) {
            $phoneVerified = $otpService->verifyOtp($data['phone'], 'phone', $data['phone_otp'], $sessionId);
            if (! $phoneVerified) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'phone_otp' => 'Phone verification code is invalid or expired.',
                ]);
            }
        }

        $tenant = Tenant::query()->create(Arr::only($data, ['domain', 'name', 'email', 'phone', 'about', 'logo', 'favicon', 'social']));
        $tenant->users()->attach(Filament::auth()->user(), ['is_owner' => true]);

        // Mark email and phone as verified only if OTPs were provided and verified
        $tenant->update([
            'email_verified_at' => $emailVerified ? now() : null,
            'phone_verified_at' => $phoneVerified ? now() : null,
        ]);

        return $tenant;
    }

    protected function getFormActions(): array
    {
        return [
            //
        ];
    }
}
