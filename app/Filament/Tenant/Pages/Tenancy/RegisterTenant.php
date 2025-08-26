<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Tenancy;

use App\Filament\Tenant\Pages\Tenancy\Schemas\TenantSchema;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Pages\Tenancy\RegisterTenant as BaseRegisterTenant;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Arr;

final class RegisterTenant extends BaseRegisterTenant
{
    protected Width|string|null $maxWidth = Width::Full;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected string $view = 'filament.tenant.pages.tenancy.register-tenant';

    public static function getLabel(): string
    {
        return 'Register Tenant';
    }

    public function form(Schema $schema): Schema
    {
        return TenantSchema::configure($schema);
    }

    protected function handleRegistration(array $data): Tenant
    {
        // Ensure domain is set (either from user input or auto-generated)
        if (blank($data['domain'])) {
            $data['domain'] = Tenant::generateSlug($data['name']);
        }

        $tenant = Tenant::query()->create(Arr::only($data, ['domain', 'name', 'email', 'phone', 'about', 'logo', 'favicon', 'social']));
        $tenant->users()->attach(Filament::auth()->user(), ['is_owner' => true]);

        return $tenant;
    }

    protected function getFormActions(): array
    {
        return [
            //
        ];
    }
}
