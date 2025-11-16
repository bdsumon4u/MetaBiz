<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Clusters\Settings\Pages;

use App\Filament\Tenant\Clusters\Settings\SettingsCluster;
use App\Filament\Tenant\Pages\Tenancy\Schemas\TenantSchema;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Panel;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Route;

final class EditProfile extends EditTenantProfile
{
    protected static ?string $slug = 'profile';

    protected static ?string $navigationLabel = 'Profile';

    protected static bool $isDiscovered = true;

    protected static ?int $navigationSort = 1;

    // protected string $view = 'filament.tenant.clusters.settings.pages.profile-page';

    protected static ?string $cluster = SettingsCluster::class;

    public static function getLabel(): string
    {
        return 'Profile';
    }

    public static function registerRoutes(Panel $panel): void
    {
        Route::name('tenant.')
            ->prefix(self::prependClusterSlug($panel, ''))
            ->group(fn () => self::routes($panel));
    }

    public function form(Schema $schema): Schema
    {
        return TenantSchema::configure($schema);
    }

    public function mount(): void
    {
        parent::mount();

        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            return;
        }

        // Show info notice if tenant is under 1 month and not fully verified
        if ($tenant->shouldRecommendVerification()) {
            Notification::make()
                ->title('Verification Recommended')
                ->body('Tenant email and phone verification is not required. But we prefer verification. So that we\'ve a good impression on your tenant.')
                ->info()
                ->persistent()
                ->send();
        }

        // Show warning if tenant requires verification
        if ($tenant->requiresVerification()) {
            Notification::make()
                ->title('Verification Required')
                ->body('Your tenant account is over 1 month old. Please verify your email and phone to access all features.')
                ->warning()
                ->persistent()
                ->send();
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $tenant = Filament::getTenant();

        if (! $tenant instanceof Tenant) {
            return $data;
        }

        // If email OTP was provided and validation passed, set email_verified_at
        // The validation rule already verified the OTP, so we can trust it's valid
        if (filled($data['email_otp'] ?? '')) {
            $email = $data['email'] ?? $tenant->email;
            if ($email) {
                $data['email_verified_at'] = now();
            }
        }

        // If phone OTP was provided and validation passed, set phone_verified_at
        // The validation rule already verified the OTP, so we can trust it's valid
        if (filled($data['phone_otp'] ?? '')) {
            $phone = $data['phone'] ?? $tenant->phone;
            if ($phone) {
                $data['phone_verified_at'] = now();
            }
        }

        // Remove OTP fields from data as they shouldn't be saved to the database
        unset($data['email_otp'], $data['phone_otp']);

        return $data;
    }

    protected function getFormActions(): array
    {
        return [
            //
        ];
    }
}
