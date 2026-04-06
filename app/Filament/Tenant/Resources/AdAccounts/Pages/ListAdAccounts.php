<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Pages;

use App\Filament\Tenant\Resources\AdAccounts\AdAccountResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
// use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListAdAccounts extends ListRecords
{
    protected static string $resource = AdAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
