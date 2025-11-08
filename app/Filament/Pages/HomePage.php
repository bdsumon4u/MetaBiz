<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Tenant;
use BackedEnum;
use Filament\Pages\Page;

final class HomePage extends Page
{
    protected static ?string $slug = '/';

    // protected static string $layout = 'filament.layouts.public';

    protected string $view = 'filament.pages.home-page';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    private ?Tenant $tenant = null;

    public function mount(): void
    {
        $host = request()->getHost();

        if ($host === domain()) {
            return;
        }

        // Use Tenant's resolveByDomain to handle both subdomains and custom domains
        $this->tenant = Tenant::resolveByDomain($host);

        if (! $this->tenant instanceof Tenant) {
            abort(404, 'Tenant not found for this domain.');
        }
    }

    public function getHeading(): string
    {
        if ($this->tenant instanceof Tenant) {
            return $this->tenant->name."'s Home";
        }

        return 'Home Page';
    }
}
