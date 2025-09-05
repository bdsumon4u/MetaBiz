<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Tenant;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Str;

final class HomePage extends Page
{
    protected static ?string $slug = '/';

    // protected static string $layout = 'filament.layouts.public';

    protected string $view = 'filament.pages.home-page';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    private ?Tenant $tenant = null;

    public function mount(): void
    {
        $domain = request()->getHost();

        if ($domain === domain()) {
            return;
        }

        if (Str::endsWith($domain, subdomain())) {
            $domain = Str::beforeLast($domain, subdomain());
        }

        $this->tenant = Tenant::query()
            ->where('domain', $domain)
            ->firstOrFail();
    }

    public function getHeading(): string
    {
        if ($this->tenant instanceof Tenant) {
            return $this->tenant->name."'s Home";
        }

        return 'Home Page';
    }
}
