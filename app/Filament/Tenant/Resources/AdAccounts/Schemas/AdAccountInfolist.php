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
                TextEntry::make('businessManager.name')
                    ->label('Business Manager')
                    ->numeric(),
                TextEntry::make('client.name')
                    ->label('Client'),
                TextEntry::make('name')
                    ->label('Ad Account Name'),
                TextEntry::make('act_id')
                    ->label('Ad Account ID'),
                TextEntry::make('status')
                    ->label('Status'),
                TextEntry::make('currency')
                    ->label('Currency'),
                TextEntry::make('balance')
                    ->label('Balance')
                    ->numeric(),
                TextEntry::make('spend_cap')
                    ->label('Spend Cap')
                    ->numeric(),
                TextEntry::make('spent_today')
                    ->label('Spent Today')
                    ->numeric(),
                TextEntry::make('spent_yesterday')
                    ->label('Spent Yesterday')
                    ->numeric(),
                TextEntry::make('spent_this_month')
                    ->label('Spent This Month')
                    ->numeric(),
                TextEntry::make('spent_last_month')
                    ->label('Spent Last Month')
                    ->numeric(),
                TextEntry::make('timezone')
                    ->label('Timezone'),
                TextEntry::make('account_type')
                    ->label('Account Type'),
                TextEntry::make('description')
                    ->label('Description'),
                TextEntry::make('disable_reason')
                    ->label('Disable Reason'),
                TextEntry::make('synced_at')
                    ->label('Synced At')
                    ->dateTime(),
                TextEntry::make('created_at')
                    ->dateTime(),
                TextEntry::make('updated_at')
                    ->dateTime(),
            ]);
    }
}
