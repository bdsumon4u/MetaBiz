<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\BusinessManagers\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class BusinessManagerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('bm_id')
                    ->required(),
                TextInput::make('access_token')
                    ->required(),
                TextInput::make('ad_account_prefix'),
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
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
