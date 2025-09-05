<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\AdAccounts\Pages;

use App\Filament\Tenant\Resources\AdAccounts\AdAccountResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateAdAccount extends CreateRecord
{
    protected static string $resource = AdAccountResource::class;
}
