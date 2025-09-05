<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class AdAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('tenant_id')
                    ->required()
                    ->numeric(),
                TextInput::make('business_manager_id')
                    ->required()
                    ->numeric(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('act_id')
                    ->required(),
                TextInput::make('status')
                    ->required(),
                TextInput::make('currency')
                    ->required(),
                TextInput::make('balance')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('synced_at'),
            ]);
    }
}
