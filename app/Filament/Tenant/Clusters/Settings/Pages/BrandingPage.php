<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Clusters\Settings\Pages;

use App\Filament\Tenant\Clusters\Settings\SettingsCluster;
use Filament\Pages\Page;

final class BrandingPage extends Page
{
    protected static ?string $slug = 'branding';

    protected static ?string $navigationLabel = 'Branding';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.tenant.clusters.settings.pages.branding-page';

    protected static ?string $cluster = SettingsCluster::class;
}
