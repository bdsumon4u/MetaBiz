<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Clusters\Settings\Pages;

use App\Filament\Tenant\Clusters\Settings\SettingsCluster;
use App\Filament\Tenant\Pages\Tenancy\Schemas\TenantSchema;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Panel;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Route;

final class EditProfile extends EditTenantProfile implements HasForms
{
    use InteractsWithForms;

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
        return $schema->components([
            TenantSchema::nameField(),
            TenantSchema::domainField(),
            TenantSchema::aboutField(),
        ])->columns(2);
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

    protected function getFormActions(): array
    {
        return [
            //
        ];
    }
}
