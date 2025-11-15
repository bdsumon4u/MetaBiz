<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Clusters\Settings\Pages;

use App\Filament\Tenant\Clusters\Settings\SettingsCluster;
use App\Filament\Tenant\Pages\Tenancy\Schemas\TenantSchema;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

final class ContactPage extends Page
{
    protected static ?string $slug = 'contact';

    protected static ?string $navigationLabel = 'Contact';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.tenant.clusters.settings.pages.contact-page';

    protected static ?string $cluster = SettingsCluster::class;

    public function form(Schema $schema): Schema
    {
        return $schema->components(TenantSchema::contactFields())->columns(2);
    }
}
