<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Tenancy;

use App\Filament\Tenant\Pages\Tenancy\Schemas\TenantSchema;
use Filament\Pages\Tenancy\EditTenantProfile as BaseEditTenantProfile;
use Filament\Schemas\Schema;

final class EditTenantProfile extends BaseEditTenantProfile
{
    protected static ?string $slug = 'tenant';

    public static function getLabel(): string
    {
        return 'Tenant Profile';
    }

    public function form(Schema $schema): Schema
    {
        return TenantSchema::configure($schema);
    }
}
