<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\BusinessManagers\Pages;

use App\Filament\Tenant\Resources\BusinessManagers\BusinessManagerResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateBusinessManager extends CreateRecord
{
    protected static string $resource = BusinessManagerResource::class;
}
