<?php

declare(strict_types=1);

namespace App\Filament\Responses\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Filament\Facades\Filament;
use Filament\Http\Controllers\RedirectToTenantController;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

final class LoginResponse implements Responsable
{
    // @phpstan-ignore-next-line
    public function toResponse($request): RedirectResponse|Redirector // @pest-ignore-type
    {
        if (Filament::getCurrentPanel()->hasTenancy()) {
            return redirect()->intended(action(RedirectToTenantController::class));
        }

        return redirect()->intended(Filament::getCurrentPanel()->getUrl());
    }
}
