<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\BusinessManagers;

use App\Filament\Tenant\Resources\BusinessManagers\Pages\CreateBusinessManager;
use App\Filament\Tenant\Resources\BusinessManagers\Pages\EditBusinessManager;
use App\Filament\Tenant\Resources\BusinessManagers\Pages\FacebookOAuthRedirect;
use App\Filament\Tenant\Resources\BusinessManagers\Pages\ListBusinessManagers;
use App\Filament\Tenant\Resources\BusinessManagers\Pages\ViewBusinessManager;
use App\Filament\Tenant\Resources\BusinessManagers\Schemas\BusinessManagerForm;
use App\Filament\Tenant\Resources\BusinessManagers\Schemas\BusinessManagerInfolist;
use App\Filament\Tenant\Resources\BusinessManagers\Tables\BusinessManagersTable;
use App\Models\BusinessManager;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class BusinessManagerResource extends Resource
{
    protected static ?string $model = BusinessManager::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return BusinessManagerForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BusinessManagerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BusinessManagersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBusinessManagers::route('/'),
            // 'create' => CreateBusinessManager::route('/create'),
            'oauth' => FacebookOAuthRedirect::route('/oauth'),
            'view' => ViewBusinessManager::route('/{record}'),
            'edit' => EditBusinessManager::route('/{record}/edit'),
        ];
    }
}
