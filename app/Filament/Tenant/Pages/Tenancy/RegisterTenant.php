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

    protected function handleRegistration(array $data): Tenant
    {
        // Verify OTPs before registration
        $sessionId = session()->getId();
        $otpService = app(OtpService::class);

        // Verify email OTP
        if (! $otpService->verifyOtp($data['email'], 'email', $data['email_otp'] ?? '', $sessionId)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email_otp' => 'Email verification code is invalid or expired.',
            ]);
        }

        // Verify phone OTP
        if (! $otpService->verifyOtp($data['phone'], 'phone', $data['phone_otp'] ?? '', $sessionId)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'phone_otp' => 'Phone verification code is invalid or expired.',
            ]);
        }

        $tenant = Tenant::query()->create(Arr::only($data, ['domain', 'name', 'email', 'phone', 'about', 'logo', 'favicon', 'social']));
        $tenant->users()->attach(Filament::auth()->user(), ['is_owner' => true]);

        // Mark email and phone as verified
        $tenant->update([
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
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
