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
                TextEntry::make('spend_cap')
                    ->numeric(),
                TextEntry::make('spent_today')
                    ->numeric(),
                TextEntry::make('spent_yesterday')
                    ->numeric(),
                TextEntry::make('spent_this_month')
                    ->numeric(),
                TextEntry::make('spent_last_month')
                    ->numeric(),
                TextEntry::make('timezone'),
                TextEntry::make('account_type'),
                TextEntry::make('description'),
                TextEntry::make('disable_reason'),
                TextEntry::make('last_sync_at')
                    ->dateTime(),
                TextEntry::make('synced_at')
                    ->dateTime(),
                TextEntry::make('created_at')
                    ->dateTime(),
                TextEntry::make('updated_at')
                    ->dateTime(),
            ]);
    }
}
