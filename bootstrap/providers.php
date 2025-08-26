<?php

declare(strict_types=1);

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\Filament\PublicPanelProvider::class,
    App\Providers\Filament\SentinelPanelProvider::class,
    App\Providers\Filament\DomainTenantProvider::class,
    App\Providers\Filament\TenantPanelProvider::class,
];
