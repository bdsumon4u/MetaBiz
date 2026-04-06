<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Schemas;

use App\Enums\AdAccountStatus;
use App\Enums\Currency;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class AdAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('business_manager_id')
                    ->relationship('businessManager', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('client_id')
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable(),
                TextInput::make('name')->label('Ad Account Name')->required(),
                TextInput::make('act_id')->label('Ad Account ID')->required(),
                Select::make('status')->label('Status')->options(AdAccountStatus::class)->required()->default(AdAccountStatus::ACTIVE)->searchable(),
                Select::make('currency')->label('Currency')->options(Currency::class)->required()->default(Currency::USD)->searchable(),
                TextInput::make('balance')->label('Balance')->required()->numeric()->default(0),
                TextInput::make('spend_cap')->label('Spend Cap')->numeric()->nullable(),
                TextInput::make('timezone')->label('Timezone')->nullable(),
                DateTimePicker::make('synced_at'),
            ]);
    }
}
