<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Clusters\Settings\Pages;

use App\Filament\Tenant\Clusters\Settings\SettingsCluster;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

final class CustomDomain extends Page
{
    protected static ?string $slug = 'domain';

    protected static ?string $navigationLabel = 'Domain';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.tenant.clusters.settings.pages.custom-domain';

    protected static ?string $cluster = SettingsCluster::class;

    public static function getLabel(): string
    {
        return 'Domain';
    }

    // @phpstan-ignore-next-line
    public function getTitle(): string|Htmlable
    {
        return self::getLabel();
    }
}
