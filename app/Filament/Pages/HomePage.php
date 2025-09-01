<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Tenant;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;

final class HomePage extends Page
{
    protected static ?string $slug = '/';

    // protected static string $layout = 'filament.layouts.public';

    protected string $view = 'filament.pages.home-page';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    public function getHeading(): string
    {
        if ($tenant = Filament::getTenant()) {
            /** @var Tenant $tenant */
            return $tenant->name."'s Home";
        }

        return 'Home Page';
    }
}
