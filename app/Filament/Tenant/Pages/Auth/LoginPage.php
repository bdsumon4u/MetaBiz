<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages\Auth;

use Filament\Auth\Pages\Login;

final class LoginPage extends Login
{
    public function mount(): void
    {
        parent::mount();

        if (! app()->isProduction()) {
            $this->form->fill([
                'email' => 'test@example.com',
                'password' => 'password',
            ]);
        }
    }
}
