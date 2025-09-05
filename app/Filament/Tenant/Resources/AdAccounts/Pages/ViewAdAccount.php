<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Pages;

use App\Filament\Tenant\Resources\AdAccounts\AdAccountResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

final class ViewAdAccount extends ViewRecord
{
    protected static string $resource = AdAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
