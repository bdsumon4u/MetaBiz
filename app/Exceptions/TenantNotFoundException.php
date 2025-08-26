<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;

final class TenantNotFoundException extends ModelNotFoundException
{
    //
}
