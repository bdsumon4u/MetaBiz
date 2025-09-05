<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

final class AdAccountInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('tenant_id')
                    ->numeric(),
                TextEntry::make('business_manager_id')
                    ->numeric(),
                TextEntry::make('name'),
                TextEntry::make('act_id'),
                TextEntry::make('status'),
                TextEntry::make('currency'),
                TextEntry::make('balance')
                    ->numeric(),
                TextEntry::make('synced_at')
                    ->dateTime(),
                TextEntry::make('created_at')
                    ->dateTime(),
                TextEntry::make('updated_at')
                    ->dateTime(),
            ]);
    }
}
