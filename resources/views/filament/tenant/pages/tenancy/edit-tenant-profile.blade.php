<x-filament-panels::page>
    @php
        $tenant = \Filament\Facades\Filament::getTenant();
    @endphp

    @if($tenant && !$tenant->isOlderThanOneMonth() && (!$tenant->hasVerifiedEmail() || !$tenant->hasVerifiedPhone()))
        <x-filament::banner
            color="info"
            icon="heroicon-o-information-circle"
        >
            Tenant email and phone verification is not required. But we prefer verification. So that we've a good impression on your tenant.
        </x-filament::banner>
    @endif

    @if($tenant && $tenant->needsVerification())
        <x-filament::banner
            color="warning"
            icon="heroicon-o-exclamation-triangle"
        >
            Your tenant account is over 1 month old. Please verify your email and phone to access all features.
        </x-filament::banner>
    @endif

    {{ $this->form }}
</x-filament-panels::page>

