<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Clusters\Settings\Pages;

use App\Filament\Tenant\Clusters\Settings\SettingsCluster;
use App\Filament\Tenant\Pages\Tenancy\Schemas\TenantSchema;
use Filament\Facades\Filament;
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

    protected function getFormActions(): array
    {
        return [
            //
        ];
    }
}
