<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Filament\Tenant\Clusters\Settings\Pages\ContactPage;
use App\Models\Tenant;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireTenantVerification
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        // Skip if no tenant or tenant doesn't require verification
        if (! $tenant instanceof Tenant || ! $tenant->requiresVerification()) {
            return $next($request);
        }

        if ($request->fullUrlIs(ContactPage::getUrl())) {
            return $next($request);
        }

        return redirect()
            ->to(ContactPage::getUrl())
            ->with('warning', 'Please verify your email and phone to access all features.');
    }
}
