<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\BusinessManagers\Pages;

use App\Filament\Tenant\Resources\BusinessManagers\BusinessManagerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListBusinessManagers extends ListRecords
{
    protected static string $resource = BusinessManagerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
